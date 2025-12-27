import 'dart:convert';
import 'package:flutter/cupertino.dart';
import 'package:http/http.dart' as http;
import 'config.dart';
import 'storage.dart';

class ApiClient {
  static const _timeout = Duration(seconds: 50);

  static Map<String, dynamic> safeJson(String raw) {
    try {
      final d = jsonDecode(raw);
      if (d is Map<String, dynamic>) return d;
      return {'raw': d};
    } catch (_) {
      return {'raw': raw};
    }
  }

  static Future<Map<String, String>> authHeaders() async {
    final token = await Storage.getToken();
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  static Future<Map<String, dynamic>> login(String email, String password) async {
    final uri = Uri.parse('$baseUrl/api/auth/login');
    debugPrint('LOGIN -> $uri');
    final res = await http.post(
      uri,
      headers: const {'Accept': 'application/json', 'Content-Type': 'application/json'},
      body: jsonEncode({'email': email, 'password': password}),
    ).timeout(_timeout);

    final body = safeJson(res.body);
    if (res.statusCode >= 200 && res.statusCode < 300) return body;
    throw Exception(body['message'] ?? 'Login failed (${res.statusCode})');
  }

  static Future<Map<String, dynamic>> me() async {
    final uri = Uri.parse('$baseUrl/api/auth/me');
    final headers = await authHeaders();
    final res = await http.get(uri, headers: headers).timeout(_timeout);

    final body = safeJson(res.body);
    if (res.statusCode >= 200 && res.statusCode < 300) return body;
    throw Exception(body['message'] ?? 'Me failed (${res.statusCode})');
  }

  static Future<List<dynamic>> getList(String path) async {
    final uri = Uri.parse('$baseUrl$path');
    final headers = await authHeaders();
    final res = await http.get(uri, headers: headers).timeout(_timeout);

    final body = safeJson(res.body);
    if (res.statusCode >= 200 && res.statusCode < 300) {
      if (body['data'] is List) return List<dynamic>.from(body['data']);
      if (body['raw'] is List) return List<dynamic>.from(body['raw']);
      // fallback: nếu backend trả {ok:true, items:[...]}
      for (final k in ['items','products','orders','customers']) {
        if (body[k] is List) return List<dynamic>.from(body[k]);
      }
      return [];
    }
    throw Exception(body['message'] ?? 'GET $path failed (${res.statusCode})');
  }

  static Future<Map<String, dynamic>> getOrderDetail(String id) async {
    final uri = Uri.parse('$baseUrl/api/orders/$id');
    final headers = await authHeaders();
    final res = await http.get(uri, headers: headers).timeout(_timeout);

    final body = safeJson(res.body);
    if (res.statusCode >= 200 && res.statusCode < 300) return body;
    throw Exception(body['message'] ?? 'Order detail failed (${res.statusCode})');
  }
}
