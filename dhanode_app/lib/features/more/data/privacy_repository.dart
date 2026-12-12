import 'package:intl/intl.dart';
import 'package:uuid/uuid.dart';

import '../../../core/config/app_config.dart';
import '../../../core/models/user_model.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_exceptions.dart';

/// The phrase the server expects before it schedules an account deletion.
const String accountDeletionPhrase = 'DELETE MY ACCOUNT';

DateTime? _date(dynamic value) =>
    value == null ? null : DateTime.tryParse(value.toString())?.toLocal();

/// "17 Dec 2026" in the phone's time zone; empty when the date is unknown.
String formatPrivacyDate(DateTime? date) =>
    date == null ? '' : DateFormat('d MMM yyyy').format(date);

/// The server compares the phrase without case and outer spaces; do the same.
bool isDeletionPhrase(String typed) =>
    typed.trim().toUpperCase() == accountDeletionPhrase;

/// True when the signed-in user is the owner in the current business context.
bool isBusinessOwner(UserModel? user) {
  final role = (user?.role ?? '').trim().toLowerCase().replaceAll(' ', '_');
  return role == 'owner' || role == 'business_owner';
}

/// Text to show for a failed call: the server's own words when it sent any.
String privacyErrorMessage(Object error) {
  if (error is ValidationException) return error.allErrorsCombined;
  if (error is ApiException) return error.message;
  return 'Something went wrong. Please try again.';
}

class AccountDeletionRequest {
  const AccountDeletionRequest({
    required this.id,
    required this.status,
    required this.scope,
    this.requestedAt,
    this.scheduledDeletionAt,
    this.cancellationDeadline,
  });

  final String id;
  final String status;
  final String scope;
  final DateTime? requestedAt;
  final DateTime? scheduledDeletionAt;
  final DateTime? cancellationDeadline;

  bool get isScheduled => status == 'scheduled';
  bool get includesBusinesses => scope == 'account_and_businesses';

  static AccountDeletionRequest? fromJson(dynamic json) {
    if (json is! Map || json['id'] == null) return null;
    return AccountDeletionRequest(
      id: json['id'].toString(),
      status: json['status']?.toString() ?? '',
      scope: json['scope']?.toString() ?? 'account',
      requestedAt: _date(json['requested_at']),
      scheduledDeletionAt: _date(json['scheduled_deletion_at']),
      cancellationDeadline: _date(json['cancellation_deadline']),
    );
  }
}

/// Answer to "send me a deletion OTP": either a code was sent, or a deletion
/// was already scheduled and the server returned that one instead.
class DeletionOtpResult {
  const DeletionOtpResult({
    required this.otpSent,
    this.expiresInSeconds,
    this.existing,
  });

  final bool otpSent;
  final int? expiresInSeconds;
  final AccountDeletionRequest? existing;
}

class DataExport {
  const DataExport({
    required this.id,
    required this.status,
    required this.scope,
    this.includeSecurityLog = false,
    this.createdAt,
    this.completedAt,
    this.expiresAt,
    this.failureReason,
    this.downloadUrl,
  });

  final String id;
  final String status;
  final String scope;
  final bool includeSecurityLog;
  final DateTime? createdAt;
  final DateTime? completedAt;
  final DateTime? expiresAt;
  final String? failureReason;
  final String? downloadUrl;

  bool get isInProgress => status == 'queued' || status == 'processing';
  bool get isReady => status == 'ready';
  bool get isFailed => status == 'failed';
  bool get isExpired => status == 'expired';
  bool get includesBusiness => scope == 'personal_and_business';

  static DataExport? fromJson(dynamic json) {
    if (json is! Map || json['id'] == null) return null;
    return DataExport(
      id: json['id'].toString(),
      status: json['status']?.toString() ?? '',
      scope: json['scope']?.toString() ?? 'personal',
      includeSecurityLog: json['include_security_log'] == true,
      createdAt: _date(json['created_at']),
      completedAt: _date(json['completed_at']),
      expiresAt: _date(json['expires_at']),
      failureReason: json['failure_reason']?.toString(),
      downloadUrl: json['download_url']?.toString(),
    );
  }
}

class PrivacyOverview {
  const PrivacyOverview({this.deletionRequest, this.latestExport});

  final AccountDeletionRequest? deletionRequest;
  final DataExport? latestExport;

  /// The deletion that is waiting for its date, if there is one.
  AccountDeletionRequest? get scheduledDeletion =>
      deletionRequest?.isScheduled == true ? deletionRequest : null;
}

/// Account deletion and data export calls. Uses the shared [ApiClient], so the
/// base URL, bearer token and error mapping are the same as everywhere else.
class PrivacyRepository {
  final ApiClient _api = ApiClient();

  static Map<String, dynamic> _map(dynamic json) =>
      json is Map ? Map<String, dynamic>.from(json) : <String, dynamic>{};

  Future<PrivacyOverview> overview() async {
    final data =
        (await _api.get<Map<String, dynamic>>('/me/privacy', fromJson: _map))
                .data ??
            const {};
    return PrivacyOverview(
      deletionRequest: AccountDeletionRequest.fromJson(data['deletion_request']),
      latestExport: DataExport.fromJson(data['latest_export']),
    );
  }

  /// Step 1: asks the server to send a deletion OTP to [channel].
  Future<DeletionOtpResult> sendDeletionOtp(String channel) async {
    final data = (await _api.post<Map<String, dynamic>>(
          '/account-deletion-requests',
          data: {'channel': channel},
          fromJson: _map,
        ))
            .data ??
        const {};
    return DeletionOtpResult(
      otpSent: data['otp_sent'] == true,
      expiresInSeconds: int.tryParse('${data['otp_expires_in'] ?? ''}'),
      existing: AccountDeletionRequest.fromJson(data['request']),
    );
  }

  /// Step 2: confirms with the OTP and the phrase. The account is only
  /// scheduled for deletion; nothing is removed by this call.
  Future<AccountDeletionRequest> scheduleDeletion({
    required String channel,
    required String otp,
    required String confirmation,
    String? reason,
  }) async {
    final trimmedReason = reason?.trim() ?? '';
    final data = (await _api.post<Map<String, dynamic>>(
          '/account-deletion-requests',
          data: {
            'channel': channel,
            'otp': otp,
            'confirmation': confirmation.trim(),
            if (trimmedReason.isNotEmpty) 'reason': trimmedReason,
          },
          fromJson: _map,
        ))
            .data ??
        const {};
    final request = AccountDeletionRequest.fromJson(data['request']);
    if (request == null) {
      throw ApiException('The server did not confirm the deletion request.');
    }
    return request;
  }

  Future<void> cancelDeletion(String id) => _api
      .delete('/account-deletion-requests/${Uri.encodeComponent(id)}');

  /// Asks for a new export. Each call sends a fresh Idempotency-Key.
  Future<DataExport> requestExport({bool includeSecurityLog = false}) async {
    final data = (await _api.post<Map<String, dynamic>>(
          '/data-exports',
          idempotencyKey: const Uuid().v4(),
          data: {'include_security_log': includeSecurityLog},
          fromJson: _map,
        ))
            .data ??
        const {};
    final export = DataExport.fromJson(data['export']);
    if (export == null) {
      throw ApiException('The server did not return the export.');
    }
    return export;
  }

  Future<DataExport> export(String id) async {
    final data = (await _api.get<Map<String, dynamic>>(
          '/data-exports/${Uri.encodeComponent(id)}',
          fromJson: _map,
        ))
            .data ??
        const {};
    final export = DataExport.fromJson(data['export']);
    if (export == null) {
      throw ApiException('The server did not return the export.');
    }
    return export;
  }

  /// The download link is opened outside the app, so only accept a link on
  /// the same server (scheme, host and port) the app is configured to talk to.
  /// Anything else is refused.
  static Uri? safeDownloadUri(String? url) {
    if (url == null || url.isEmpty) return null;
    final uri = Uri.tryParse(url);
    final api = Uri.parse(AppConfig.apiBaseUrl);
    if (uri == null || !uri.hasAuthority) return null;
    if (uri.scheme != api.scheme || uri.host != api.host) return null;
    if (uri.port != api.port || uri.userInfo.isNotEmpty) return null;
    return uri;
  }
}
