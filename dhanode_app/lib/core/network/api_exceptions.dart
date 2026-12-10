class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final dynamic rawData;

  ApiException(this.message, {this.statusCode, this.rawData});

  @override
  String toString() => message;
}

class ValidationException extends ApiException {
  final Map<String, List<String>> errors;

  ValidationException(
    String message, {
    int? statusCode,
    required this.errors,
    dynamic rawData,
  }) : super(message, statusCode: statusCode ?? 422, rawData: rawData);

  String? getFirstError(String field) {
    if (errors.containsKey(field) && errors[field]!.isNotEmpty) {
      return errors[field]!.first;
    }
    return null;
  }

  String get allErrorsCombined {
    final List<String> list = [];
    errors.forEach((_, msgs) => list.addAll(msgs));
    return list.isNotEmpty ? list.join('\n') : message;
  }
}

class UnauthorizedException extends ApiException {
  UnauthorizedException([String message = 'Session expired. Please log in again.'])
      : super(message, statusCode: 401);
}

class ForbiddenException extends ApiException {
  ForbiddenException([String message = 'You do not have permission to perform this action.'])
      : super(message, statusCode: 403);
}

class NotFoundException extends ApiException {
  NotFoundException([String message = 'Resource not found.'])
      : super(message, statusCode: 404);
}

class ConflictException extends ApiException {
  ConflictException([String message = 'Stale data or concurrency conflict occurred.'])
      : super(message, statusCode: 409);
}

class LowCreditsException extends ApiException {
  LowCreditsException(
      [String message = 'You have low credits. Please add credits.',
      dynamic rawData])
      : super(message, statusCode: 402, rawData: rawData);
}

class RateLimitException extends ApiException {
  final int? retryAfterSeconds;

  RateLimitException([String message = 'Too many requests. Please slow down.', this.retryAfterSeconds])
      : super(message, statusCode: 429);
}

class ServerException extends ApiException {
  ServerException([String message = 'Internal server error occurred.'])
      : super(message, statusCode: 500);
}

class NetworkException extends ApiException {
  NetworkException([String message = 'Unable to connect to server. Please check your internet connection.'])
      : super(message, statusCode: 0);
}
