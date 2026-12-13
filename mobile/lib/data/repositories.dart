import '../core/api_client.dart';
import '../models/models.dart';

class AuthRepository {
  AuthRepository(this._client);

  final ApiClient _client;

  Future<AuthResult> register({
    required String firstName,
    required String lastName,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    final result = await _client.post(
      '/api/v1/auth/register',
      body: {
        'first_name': firstName,
        'last_name': lastName,
        'email': email,
        'phone': phone,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
    final data = result['data'] as Map<String, dynamic>;
    return AuthResult(
      token: asStr(data['token']),
      user: UserAccount.fromJson(asMap(data['user'])),
      verifyUrl: asStrOrNull(data['verify_url']),
      message: asStr(result['message']),
    );
  }

  Future<AuthResult> login({
    required String email,
    required String password,
  }) async {
    final result = await _client.post(
      '/api/v1/auth/login',
      body: {'email': email, 'password': password},
    );
    final data = result['data'] as Map<String, dynamic>;
    return AuthResult(
      token: asStr(data['token']),
      user: UserAccount.fromJson(asMap(data['user'])),
      message: asStr(result['message']),
    );
  }

  Future<void> logout() => _client.post('/api/v1/auth/logout', auth: true);

  Future<UserAccount> me() async {
    final result = await _client.get('/api/v1/auth/me', auth: true);
    final data = result['data'] as Map<String, dynamic>;
    return UserAccount.fromJson(asMap(data['user']));
  }

  Future<UserAccount?> verify(String token) async {
    final result = await _client.post(
      '/api/v1/auth/verify',
      body: {'token': token},
    );
    final data = result['data'] as Map<String, dynamic>;
    if (data['user'] == null) return null;
    return UserAccount.fromJson(asMap(data['user']));
  }

  Future<String?> resend() async {
    final result = await _client.post(
      '/api/v1/auth/resend-verification',
      auth: true,
    );
    final data = result['data'] as Map<String, dynamic>;
    return asStrOrNull(data['verify_url']);
  }
}

class CatalogRepository {
  CatalogRepository(this._client);

  final ApiClient _client;

  Future<BootstrapData> bootstrap() async {
    final result = await _client.get('/api/v1/bootstrap');
    return BootstrapData.fromJson(result['data'] as Map<String, dynamic>);
  }

  Future<MenuPage> menu({
    String query = '',
    String? category,
    String sort = 'popular',
    bool offers = false,
    int page = 1,
  }) async {
    final result = await _client.get(
      '/api/v1/menu',
      query: {
        'q': query,
        'category': category ?? '',
        'sort': sort,
        'offers': offers ? '1' : '',
        'page': '$page',
      },
    );
    return MenuPage.fromJson(result['data'] as Map<String, dynamic>);
  }

  Future<Product> product(String slug) async {
    final result = await _client.get('/api/v1/products/$slug');
    final data = result['data'] as Map<String, dynamic>;
    return Product.fromJson(asMap(data['product']));
  }
}

class CartRepository {
  CartRepository(this._client);

  final ApiClient _client;

  Future<CartData> get() async {
    final result = await _client.get('/api/v1/cart', auth: true);
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }

  Future<CartData> add({
    required int productId,
    int quantity = 1,
    List<int>? optionValueIds,
    String instructions = '',
  }) async {
    final body = <String, dynamic>{
      'product_id': productId,
      'quantity': quantity,
      'instructions': instructions,
    };
    if (optionValueIds != null) {
      body['option_value_ids'] = optionValueIds;
    }
    final result = await _client.post(
      '/api/v1/cart/items',
      body: body,
      auth: true,
    );
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }

  Future<CartData> update(int itemId, int quantity) async {
    final result = await _client.post(
      '/api/v1/cart/items/$itemId',
      body: {'quantity': quantity},
      auth: true,
    );
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }

  Future<CartData> remove(int itemId) async {
    final result = await _client.post(
      '/api/v1/cart/items/$itemId/delete',
      auth: true,
    );
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }

  Future<CartData> coupon(String code) async {
    final result = await _client.post(
      '/api/v1/cart/coupon',
      body: {'code': code},
      auth: true,
    );
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }

  Future<CartData> removeCoupon() async {
    final result = await _client.post('/api/v1/cart/coupon/remove', auth: true);
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }

  Future<CartData> orderType(String type) async {
    final result = await _client.post(
      '/api/v1/cart/order-type',
      body: {'order_type': type},
      auth: true,
    );
    return CartData.fromJson(asMap((result['data'] as Map)['cart']));
  }
}

class OrderRepository {
  OrderRepository(this._client);

  final ApiClient _client;

  Future<CheckoutBundle> checkout() async {
    final result = await _client.get('/api/v1/checkout', auth: true);
    return CheckoutBundle.fromJson(result['data'] as Map<String, dynamic>);
  }

  Future<({FoodOrder order, String message, String? warning})> place(
    Map<String, dynamic> body,
  ) async {
    final result = await _client.post(
      '/api/v1/checkout',
      body: body,
      auth: true,
    );
    final data = result['data'] as Map<String, dynamic>;
    return (
      order: FoodOrder.fromJson(asMap(data['order'])),
      message: asStr(result['message']),
      warning: asStrOrNull(data['warning']),
    );
  }

  Future<List<FoodOrder>> list() async {
    final result = await _client.get('/api/v1/orders', auth: true);
    final data = result['data'] as Map<String, dynamic>;
    return asMapList(data['orders']).map(FoodOrder.fromJson).toList();
  }

  Future<FoodOrder> detail(String number) async {
    final result = await _client.get('/api/v1/orders/$number', auth: true);
    final data = result['data'] as Map<String, dynamic>;
    return FoodOrder.fromJson(asMap(data['order']));
  }
}
