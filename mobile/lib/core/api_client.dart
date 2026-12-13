import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import 'api_config.dart';
import 'token_store.dart';

class ApiException implements Exception {
  ApiException(
    this.message, {
    this.status = 0,
    this.code,
    this.errors = const {},
  });

  final String message;
  final int status;
  final String? code;
  final Map<String, List<String>> errors;

  String? field(String name) {
    final list = errors[name];
    if (list == null || list.isEmpty) return null;
    return list.join(' ');
  }

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient(this.config, this.tokens, {http.Client? httpClient})
    : _http = httpClient ?? http.Client();

  final ApiConfig config;
  final TokenStore tokens;
  final http.Client _http;
  void Function()? onUnauthorized;

  static const _timeout = Duration(seconds: 20);

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, String>? query,
    bool auth = false,
  }) {
    return _send('GET', path, query: query, auth: auth);
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    bool auth = false,
  }) {
    return _send('POST', path, body: body, auth: auth);
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, String>? query,
    Map<String, dynamic>? body,
    bool auth = false,
  }) async {
    final token = tokens.token;
    if (auth && (token == null || token.isEmpty)) {
      throw ApiException('Sign in required.', status: 401);
    }
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    final uri = config.resolve(path, query);
    try {
      final future = method == 'GET'
          ? _http.get(uri, headers: headers)
          : _http.post(uri, headers: headers, body: jsonEncode(body ?? {}));
      final response = await future.timeout(_timeout);
      return await _decode(
        response,
        hadToken: token != null && token.isNotEmpty,
      );
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw ApiException('The server took too long to respond.');
    } on SocketException {
      throw ApiException(_offline);
    } catch (_) {
      throw ApiException(_offline);
    }
  }

  Future<Map<String, dynamic>> _decode(
    http.Response response, {
    required bool hadToken,
  }) async {
    Map<String, dynamic> json = {};
    if (response.body.isNotEmpty) {
      try {
        final raw = jsonDecode(response.body);
        if (raw is Map<String, dynamic>) {
          json = raw;
        } else if (raw is Map) {
          json = Map<String, dynamic>.from(raw);
        }
      } catch (_) {
        json = {};
      }
    }
    final ok = json['ok'] == true && response.statusCode < 400;
    if (!ok) {
      if (response.statusCode == 401 && hadToken) {
        await tokens.clear();
        onUnauthorized?.call();
      }
      final message = json['message'];
      throw ApiException(
        message is String && message.trim().isNotEmpty
            ? message
            : 'Something went wrong (${response.statusCode}).',
        status: response.statusCode,
        code: json['code'] is String ? json['code'] as String : null,
        errors: _errors(json['errors']),
      );
    }
    final data = json['data'];
    return {
      'message': json['message'] is String ? json['message'] as String : '',
      'data': data is Map<String, dynamic>
          ? data
          : data is Map
          ? Map<String, dynamic>.from(data)
          : <String, dynamic>{},
    };
  }

  Map<String, List<String>> _errors(Object? raw) {
    if (raw is! Map) return {};
    final out = <String, List<String>>{};
    raw.forEach((key, value) {
      if (value is List) {
        out['$key'] = value.map((item) => '$item').toList();
      } else if (value != null) {
        out['$key'] = ['$value'];
      }
    });
    return out;
  }

  static const _offline =
      'Cannot reach the Foodie Lovers server. Check the API address and that XAMPP is running.';
}
