import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../core/token_store.dart';
import '../data/repositories.dart';
import '../models/models.dart';

class AuthController extends ChangeNotifier {
  AuthController(this._repo, this._tokens);

  final AuthRepository _repo;
  final TokenStore _tokens;

  UserAccount? user;
  bool offline = false;
  String? verifyUrl;

  bool get isLoggedIn => _tokens.token != null && (user != null || offline);

  Future<void> restore() async {
    if (_tokens.token == null) return;
    try {
      user = await _repo.me();
      offline = false;
    } on ApiException catch (error) {
      if (error.status == 401) {
        user = null;
        offline = false;
      } else {
        offline = true;
      }
    } catch (_) {
      offline = _tokens.token != null;
    }
    notifyListeners();
  }

  Future<String?> login(String email, String password) async {
    try {
      final result = await _repo.login(email: email, password: password);
      await _tokens.save(result.token);
      user = result.user;
      offline = false;
      verifyUrl = null;
      notifyListeners();
      return null;
    } on ApiException catch (error) {
      return error.message;
    }
  }

  Future<String?> register({
    required String firstName,
    required String lastName,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    try {
      final result = await _repo.register(
        firstName: firstName,
        lastName: lastName,
        email: email,
        phone: phone,
        password: password,
        passwordConfirmation: passwordConfirmation,
      );
      await _tokens.save(result.token);
      user = result.user;
      offline = false;
      verifyUrl = result.verifyUrl;
      notifyListeners();
      return null;
    } on ApiException catch (error) {
      return error.field('email') ??
          error.field('phone') ??
          error.field('password') ??
          error.message;
    }
  }

  Future<String?> resendVerification() async {
    try {
      verifyUrl = await _repo.resend();
      notifyListeners();
      return null;
    } on ApiException catch (error) {
      return error.message;
    }
  }

  Future<String?> verifyEmail(String token) async {
    try {
      final fresh = await _repo.verify(token);
      if (fresh != null) user = fresh;
      verifyUrl = null;
      notifyListeners();
      return null;
    } on ApiException catch (error) {
      return error.message;
    }
  }

  Future<void> logout() async {
    try {
      if (_tokens.token != null) {
        await _repo.logout();
      }
    } catch (_) {
      // The local token is cleared either way.
    }
    await _tokens.clear();
    user = null;
    offline = false;
    verifyUrl = null;
    notifyListeners();
  }

  void kick() {
    user = null;
    offline = false;
    verifyUrl = null;
    notifyListeners();
  }

  void replaceUser(UserAccount next) {
    user = next;
    notifyListeners();
  }
}

class CartController extends ChangeNotifier {
  CartController(this._repo, this._auth) {
    _auth.addListener(_sync);
    if (_auth.isLoggedIn) {
      load();
    }
  }

  final CartRepository _repo;
  final AuthController _auth;

  CartData? cart;
  bool loading = false;
  String? error;

  int get count => cart?.count ?? 0;

  Future<void> load() async {
    if (!_auth.isLoggedIn) {
      cart = null;
      notifyListeners();
      return;
    }
    loading = true;
    error = null;
    notifyListeners();
    try {
      cart = await _repo.get();
    } on ApiException catch (err) {
      error = err.message;
    } catch (_) {
      error = 'Could not load the cart.';
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<String?> add({
    required int productId,
    int quantity = 1,
    List<int>? optionValueIds,
    String instructions = '',
  }) async {
    try {
      cart = await _repo.add(
        productId: productId,
        quantity: quantity,
        optionValueIds: optionValueIds,
        instructions: instructions,
      );
      error = null;
      notifyListeners();
      return null;
    } on ApiException catch (err) {
      return err.message;
    }
  }

  Future<String?> setQuantity(int itemId, int quantity) async {
    try {
      cart = quantity < 1
          ? await _repo.remove(itemId)
          : await _repo.update(itemId, quantity);
      notifyListeners();
      return null;
    } on ApiException catch (err) {
      return err.message;
    }
  }

  Future<String?> remove(int itemId) async {
    try {
      cart = await _repo.remove(itemId);
      notifyListeners();
      return null;
    } on ApiException catch (err) {
      return err.message;
    }
  }

  Future<String?> applyCoupon(String code) async {
    try {
      cart = await _repo.coupon(code);
      notifyListeners();
      return null;
    } on ApiException catch (err) {
      return err.message;
    }
  }

  Future<String?> clearCoupon() async {
    try {
      cart = await _repo.removeCoupon();
      notifyListeners();
      return null;
    } on ApiException catch (err) {
      return err.message;
    }
  }

  Future<String?> setOrderType(String type) async {
    try {
      cart = await _repo.orderType(type);
      notifyListeners();
      return null;
    } on ApiException catch (err) {
      return err.message;
    }
  }

  void clearLocal() {
    cart = const CartData(
      orderType: 'delivery',
      items: [],
      count: 0,
      warnings: [],
      subtotalLabel: '',
      deliveryLabel: '',
      discountLabel: '',
      totalLabel: '',
      total: '0.00',
      currencySymbol: 'K',
    );
    notifyListeners();
  }

  void _sync() {
    if (!_auth.isLoggedIn) {
      cart = null;
      error = null;
      notifyListeners();
      return;
    }
    load();
  }

  @override
  void dispose() {
    _auth.removeListener(_sync);
    super.dispose();
  }
}

class ShellController extends ChangeNotifier {
  int index = 0;
  String menuQuery = '';
  String? menuCategory;
  bool menuOffers = false;
  int menuToken = 0;

  void go(int value) {
    if (index == value) return;
    index = value;
    notifyListeners();
  }

  void openMenu({String query = '', String? category, bool offers = false}) {
    menuQuery = query;
    menuCategory = category;
    menuOffers = offers;
    menuToken++;
    index = 1;
    notifyListeners();
  }
}
