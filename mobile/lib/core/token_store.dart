import 'package:shared_preferences/shared_preferences.dart';

class TokenStore {
  TokenStore(this._prefs);

  static const _key = 'auth_token';
  final SharedPreferences _prefs;
  String? _token;

  String? get token => _token;

  Future<void> load() async {
    _token = _prefs.getString(_key);
  }

  Future<void> save(String token) async {
    _token = token;
    await _prefs.setString(_key, token);
  }

  Future<void> clear() async {
    _token = null;
    await _prefs.remove(_key);
  }
}
