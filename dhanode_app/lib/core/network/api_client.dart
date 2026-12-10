import 'package:dio/dio.dart';
import 'package:uuid/uuid.dart';
import '../config/app_config.dart';
import '../storage/secure_storage_service.dart';
import 'api_exceptions.dart';
import 'api_response.dart';

class ApiClient {
  static final ApiClient _instance = ApiClient._internal();
  factory ApiClient() => _instance;

  late final Dio _dio;
  final StorageService _storage = StorageService();
  bool _isRefreshing = false;

  ApiClient._internal() {
    _dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiBaseUrl,
        connectTimeout: AppConfig.connectTimeout,
        receiveTimeout: AppConfig.receiveTimeout,
        sendTimeout: AppConfig.sendTimeout,
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-App-Version': AppConfig.appVersion,
        },
      ),
    );

    _setupInterceptors();
  }

  Dio get rawDio => _dio;

  void _setupInterceptors() {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          // Attach Bearer token if available
          final token = await _storage.getToken();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }

          // Attach Tenant context
          final businessId = _storage.getActiveBusinessId();
          if (businessId != null && businessId.isNotEmpty) {
            options.headers['X-Business-Id'] = businessId;
          }

          final branchId = _storage.getActiveBranchId();
          if (branchId != null && branchId.isNotEmpty) {
            options.headers['X-Branch-Id'] = branchId;
          }

          // Attach Unique Request ID
          options.headers['X-Request-Id'] = const Uuid().v4();

          return handler.next(options);
        },
        onError: (DioException error, handler) async {
          // Handle 401 unauthorized & single-flight token refresh
          if (error.response?.statusCode == 401 && !_isRefreshing) {
            final refreshToken = await _storage.getRefreshToken();
            if (refreshToken != null && refreshToken.isNotEmpty) {
              _isRefreshing = true;
              try {
                final deviceUuid = await _storage.getOrCreateDeviceUuid();
                final refreshResponse = await _dio.post(
                  '/auth/token/refresh',
                  data: {
                    'refresh_token': refreshToken,
                    'device_uuid': deviceUuid,
                  },
                  options: Options(headers: {'Authorization': null}),
                );

                if (refreshResponse.statusCode == 200 &&
                    refreshResponse.data != null) {
                  final newToken = refreshResponse.data['data']
                          ?['access_token'] ??
                      refreshResponse.data['access_token'];
                  final newRefresh = refreshResponse.data['data']
                          ?['refresh_token'] ??
                      refreshResponse.data['refresh_token'];

                  if (newToken != null) {
                    await _storage.saveToken(newToken.toString());
                    if (newRefresh != null) {
                      await _storage.saveRefreshToken(newRefresh.toString());
                    }

                    // Retry original request with new token
                    final retryOptions = error.requestOptions;
                    retryOptions.headers['Authorization'] = 'Bearer $newToken';
                    final clonedResponse = await _dio.fetch(retryOptions);
                    _isRefreshing = false;
                    return handler.resolve(clonedResponse);
                  }
                }
              } catch (_) {
                // Refresh failed, clear session
                await _storage.clearSession();
              } finally {
                _isRefreshing = false;
              }
            }
          }

          return handler.next(error);
        },
      ),
    );
  }

  // Generic request dispatcher with typed exception mapping
  Future<ApiResponse<T>> request<T>({
    required String path,
    required String method,
    dynamic data,
    Map<String, dynamic>? queryParameters,
    Options? options,
    T Function(dynamic json)? fromJson,
  }) async {
    try {
      final response = await _dio.request(
        path,
        data: data,
        queryParameters: queryParameters,
        options: (options ?? Options()).copyWith(method: method),
      );

      final Map<String, dynamic> responseData =
          response.data is Map<String, dynamic>
              ? response.data as Map<String, dynamic>
              : {'data': response.data, 'success': true};

      return ApiResponse<T>.fromJson(responseData, fromJson);
    } on DioException catch (e) {
      throw _handleDioError(e);
    } catch (e) {
      if (e is ApiException) rethrow;
      throw NetworkException(e.toString());
    }
  }

  Future<ApiResponse<T>> get<T>(
    String path, {
    Map<String, dynamic>? queryParameters,
    Map<String, dynamic>? headers,
    T Function(dynamic json)? fromJson,
  }) {
    return request<T>(
      path: path,
      method: 'GET',
      queryParameters: queryParameters,
      options: headers == null ? null : Options(headers: headers),
      fromJson: fromJson,
    );
  }

  Future<ApiResponse<T>> post<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    String? idempotencyKey,
    Duration? receiveTimeout,
    Duration? sendTimeout,
    T Function(dynamic json)? fromJson,
  }) {
    final opts = Options(
      headers:
          idempotencyKey == null ? null : {'Idempotency-Key': idempotencyKey},
      receiveTimeout: receiveTimeout,
      sendTimeout: sendTimeout,
    );
    return request<T>(
      path: path,
      method: 'POST',
      data: data,
      queryParameters: queryParameters,
      options: opts,
      fromJson: fromJson,
    );
  }

  Future<ApiResponse<T>> put<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    T Function(dynamic json)? fromJson,
  }) {
    return request<T>(
      path: path,
      method: 'PUT',
      data: data,
      queryParameters: queryParameters,
      fromJson: fromJson,
    );
  }

  Future<ApiResponse<T>> postMultipart<T>(
    String path, {
    required FormData data,
    T Function(dynamic json)? fromJson,
  }) {
    return request<T>(
      path: path,
      method: 'POST',
      data: data,
      options: Options(
          contentType: 'multipart/form-data',
          sendTimeout: const Duration(minutes: 15),
          receiveTimeout: const Duration(minutes: 15)),
      fromJson: fromJson,
    );
  }

  Future<ApiResponse<T>> delete<T>(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    T Function(dynamic json)? fromJson,
  }) {
    return request<T>(
      path: path,
      method: 'DELETE',
      data: data,
      queryParameters: queryParameters,
      fromJson: fromJson,
    );
  }

  ApiException _handleDioError(DioException e) {
    if (e.type == DioExceptionType.connectionTimeout ||
        e.type == DioExceptionType.sendTimeout ||
        e.type == DioExceptionType.receiveTimeout ||
        e.type == DioExceptionType.connectionError) {
      return NetworkException(
          'Unable to reach server. Please check connection.');
    }

    final response = e.response;
    if (response != null) {
      final statusCode = response.statusCode;
      final body = response.data;
      String message = 'An unexpected error occurred.';

      if (body is Map<String, dynamic>) {
        message = body['message'] as String? ?? message;

        if (statusCode == 422) {
          final errorPayload = body['error'];
          final rawErrors = body['errors'] ??
              (errorPayload is Map<String, dynamic>
                  ? errorPayload['fields']
                  : null);
          final Map<String, List<String>> mappedErrors = {};
          if (rawErrors is Map<String, dynamic>) {
            rawErrors.forEach((key, val) {
              if (val is List) {
                mappedErrors[key] = val.map((e) => e.toString()).toList();
              } else if (val is String) {
                mappedErrors[key] = [val];
              }
            });
          }
          return ValidationException(message,
              errors: mappedErrors, rawData: body);
        }
      }

      switch (statusCode) {
        case 402:
          return LowCreditsException(message, body);
        case 401:
          return UnauthorizedException(message);
        case 403:
          return ForbiddenException(message);
        case 404:
          return NotFoundException(message);
        case 409:
          return ConflictException(message);
        case 429:
          return RateLimitException(message);
        case 500:
        case 502:
        case 503:
          return ServerException(message);
        default:
          return ApiException(message, statusCode: statusCode, rawData: body);
      }
    }

    return NetworkException(e.message ?? 'Network connection failure');
  }
}
