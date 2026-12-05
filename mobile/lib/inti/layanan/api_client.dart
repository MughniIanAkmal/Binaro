import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:binaro_flutter/inti/konstanta/constants.dart';
import 'package:binaro_flutter/inti/layanan/session.dart';

/// Klien HTTP terpusat untuk semua request ke backend Laravel.
///
/// Menyatukan:
/// 1. Header standar (`Accept`, `Content-Type`).
/// 2. Header `Authorization: Bearer <token>` dari sesi Sanctum.
/// 3. Header `ngrok-skip-browser-warning`.
class ApiClient {
  ApiClient._();

  /// Callback opsional ketika server mengembalikan status 401 Unauthorized.
  static void Function()? onUnauthorized;

  static bool _unauthorizedHandled = false;

  /// Header dasar untuk setiap request.
  static Map<String, String> get headers {
    final token = AppSession.token;
    return {
      'Accept': 'application/json',
      'ngrok-skip-browser-warning': 'true',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  /// Header untuk request yang mengirim body JSON.
  static Map<String, String> get jsonHeaders => {
        ...headers,
        'Content-Type': 'application/json',
      };

  /// Bangun URL absolut dari path relatif terhadap [AppConstants.baseUrl].
  static Uri uri(String path) => Uri.parse('${AppConstants.baseUrl}$path');

  static Future<http.Response> _handleResponse(
    http.Response response, {
    required bool notifyUnauthorized,
  }) async {
    if (response.statusCode == 401) {
      final hadToken = AppSession.isLoggedIn;
      await AppSession.clear();
      if (notifyUnauthorized && hadToken && !_unauthorizedHandled) {
        _unauthorizedHandled = true;
        onUnauthorized?.call();
      }
    } else {
      _unauthorizedHandled = false;
    }
    return response;
  }

  static Future<http.Response> get(
    String path, {
    Duration? timeout,
  }) async {
    final response = await http
        .get(uri(path), headers: headers)
        .timeout(timeout ?? AppConstants.timeoutDuration);
    return _handleResponse(response, notifyUnauthorized: true);
  }

  static Future<http.Response> post(
    String path, {
    Object? body,
    Duration? timeout,
    bool notifyUnauthorized = true,
  }) async {
    final response = await http
        .post(
          uri(path),
          headers: jsonHeaders,
          body: body == null ? null : jsonEncode(body),
        )
        .timeout(timeout ?? AppConstants.timeoutDuration);
    return _handleResponse(
      response,
      notifyUnauthorized: notifyUnauthorized,
    );
  }

  static Future<http.Response> put(
    String path, {
    Object? body,
    Duration? timeout,
  }) async {
    final response = await http
        .put(
          uri(path),
          headers: jsonHeaders,
          body: body == null ? null : jsonEncode(body),
        )
        .timeout(timeout ?? AppConstants.timeoutDuration);
    return _handleResponse(response, notifyUnauthorized: true);
  }

  static Future<http.Response> delete(
    String path, {
    Duration? timeout,
  }) async {
    final response = await http
        .delete(uri(path), headers: headers)
        .timeout(timeout ?? AppConstants.timeoutDuration);
    return _handleResponse(response, notifyUnauthorized: true);
  }

  /// Decode respons JSON standar Laravel (`{ success: bool, data: ... }`).
  /// Mengembalikan `Map<String, dynamic>` bila status 200 & `success == true`,
  /// atau `null` bila gagal.
  static Map<String, dynamic>? decodeSuccessBody(http.Response response) {
    if (response.statusCode != 200) return null;
    final decoded = jsonDecode(response.body);
    if (decoded is Map<String, dynamic> && decoded['success'] == true) {
      return decoded;
    }
    return null;
  }
}
