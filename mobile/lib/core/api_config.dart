/// The hosted Foodie Lovers site. The API lives at `$baseUrl/api/v1`.
class ApiConfig {
  static const baseUrl = 'https://poetic-green-antelope-29.hostingersite.com';

  /// Older builds saved a LAN or emulator address under this key.
  static const legacyPrefKey = 'api_base_url';

  Uri resolve(String path, [Map<String, String>? query]) {
    final suffix = path.startsWith('/') ? path : '/$path';
    final uri = Uri.parse('$baseUrl$suffix');
    if (query == null || query.isEmpty) return uri;
    final cleaned = <String, String>{};
    for (final entry in query.entries) {
      if (entry.value.isNotEmpty) cleaned[entry.key] = entry.value;
    }
    return uri.replace(queryParameters: cleaned.isEmpty ? null : cleaned);
  }
}

/// Turns a menu or upload path from the API into a URL on the hosted site.
String resolveMediaUrl(String? raw) {
  if (raw == null || raw.trim().isEmpty) return '';
  final value = raw.trim();
  if (value.startsWith('asset:')) return value;
  final base = Uri.parse(ApiConfig.baseUrl);
  final parsed = Uri.tryParse(value);
  if (parsed != null && parsed.hasScheme) {
    final localHost =
        parsed.host == 'localhost' ||
        parsed.host == '10.0.2.2' ||
        parsed.host == '127.0.0.1';
    if (!localHost && parsed.scheme == 'https') return value;
    var path = parsed.path;
    const prefix = '/foodieLovers';
    if (path.startsWith('$prefix/')) {
      path = path.substring(prefix.length);
    }
    return base
        .replace(path: path, query: parsed.query.isEmpty ? null : parsed.query)
        .toString();
  }
  var path = value.startsWith('/') ? value : '/$value';
  const prefix = '/foodieLovers';
  if (path.startsWith('$prefix/')) {
    path = path.substring(prefix.length);
  }
  return base.replace(path: path).toString();
}
