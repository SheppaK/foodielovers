import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'core/api_client.dart';
import 'core/api_config.dart';
import 'core/brand.dart';
import 'core/token_store.dart';
import 'data/repositories.dart';
import 'state/controllers.dart';
import 'ui/shell.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final prefs = await SharedPreferences.getInstance();
  await prefs.remove(ApiConfig.legacyPrefKey);
  final config = ApiConfig();
  final tokens = TokenStore(prefs);
  await tokens.load();
  final client = ApiClient(config, tokens);
  final auth = AuthController(AuthRepository(client), tokens);
  client.onUnauthorized = auth.kick;
  await auth.restore();
  final cart = CartController(CartRepository(client), auth);
  runApp(FoodieApp(config: config, client: client, auth: auth, cart: cart));
}

class FoodieApp extends StatelessWidget {
  const FoodieApp({
    super.key,
    required this.config,
    required this.client,
    required this.auth,
    required this.cart,
  });

  final ApiConfig config;
  final ApiClient client;
  final AuthController auth;
  final CartController cart;

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        Provider<ApiConfig>.value(value: config),
        Provider<ApiClient>.value(value: client),
        ChangeNotifierProvider<AuthController>.value(value: auth),
        ChangeNotifierProvider<CartController>.value(value: cart),
        ChangeNotifierProvider(create: (_) => ShellController()),
        Provider(create: (_) => AuthRepository(client)),
        Provider(create: (_) => CatalogRepository(client)),
        Provider(create: (_) => CartRepository(client)),
        Provider(create: (_) => OrderRepository(client)),
      ],
      child: MaterialApp(
        title: 'Foodie Lovers',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.dark(),
        home: const AppShell(),
      ),
    );
  }
}
