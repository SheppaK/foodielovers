import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../data/repositories.dart';
import '../../models/models.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';
import 'product_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  BootstrapData? _data;
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _data == null;
      _error = null;
    });
    try {
      final data = await context.read<CatalogRepository>().bootstrap();
      if (!mounted) return;
      setState(() {
        _data = data;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingState();
    if (_error != null && _data == null) {
      return ErrorState(message: '$_error', onRetry: _load);
    }
    final data = _data!;
    final greeting = context.select<AuthController, String>(
      (auth) => auth.user?.firstName ?? 'Foodie',
    );
    final cartCount = context.select<CartController, int>((cart) => cart.count);
    return HomeView(
      data: data,
      greeting: greeting,
      cartCount: cartCount,
      onRefresh: _load,
      onSearch: (query) =>
          context.read<ShellController>().openMenu(query: query),
      onCategory: (slug) =>
          context.read<ShellController>().openMenu(category: slug),
      onOffers: () => context.read<ShellController>().openMenu(offers: true),
      onMenu: () => context.read<ShellController>().go(1),
      onCart: () => context.read<ShellController>().go(2),
      onProduct: (product) => openProduct(context, product.slug),
      onAdd: (product) => quickAdd(context, product),
    );
  }
}

class HomeView extends StatelessWidget {
  const HomeView({
    super.key,
    required this.data,
    required this.greeting,
    required this.onProduct,
    this.cartCount = 0,
    this.onRefresh,
    this.onSearch,
    this.onCategory,
    this.onOffers,
    this.onMenu,
    this.onCart,
    this.onAdd,
  });

  final BootstrapData data;
  final String greeting;
  final int cartCount;
  final Future<void> Function()? onRefresh;
  final ValueChanged<String>? onSearch;
  final ValueChanged<String>? onCategory;
  final VoidCallback? onOffers;
  final VoidCallback? onMenu;
  final VoidCallback? onCart;
  final ValueChanged<Product> onProduct;
  final ValueChanged<Product>? onAdd;

  @override
  Widget build(BuildContext context) {
    final body = ListView(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
      children: [
        Row(
          children: [
            const Expanded(child: Wordmark(compact: true)),
            _CartButton(count: cartCount, onTap: onCart),
          ],
        ),
        const SizedBox(height: 22),
        Text('Hi, $greeting', style: const TextStyle(color: BrandColors.muted)),
        const SizedBox(height: 6),
        const Text.rich(
          TextSpan(
            style: TextStyle(
              fontSize: 40,
              height: 0.98,
              fontWeight: FontWeight.w800,
              letterSpacing: -1.2,
            ),
            children: [
              TextSpan(text: 'Good Food\n'),
              TextSpan(text: 'Good '),
              TextSpan(
                text: 'Mood!',
                style: TextStyle(color: BrandColors.orange),
              ),
            ],
          ),
        ),
        const SizedBox(height: 10),
        const Text(
          'Order the crispy, the cheesy, and the late-night plates. Made when you ask, delivered while it is still worth eating.',
          style: TextStyle(color: BrandColors.muted, height: 1.45),
        ),
        const SizedBox(height: 16),
        TextField(
          textInputAction: TextInputAction.search,
          onSubmitted: onSearch,
          decoration: const InputDecoration(
            hintText: 'Search your favourite food',
            prefixIcon: Icon(Icons.search, color: BrandColors.muted),
          ),
        ),
        const SizedBox(height: 16),
        Row(
          children: [
            Expanded(
              child: PrimaryButton(label: 'Order now', onPressed: onMenu),
            ),
            const SizedBox(width: 10),
            GhostButton(label: 'Offers', onPressed: onOffers),
          ],
        ),
        const SizedBox(height: 28),
        const SectionTitle('Categories'),
        const SizedBox(height: 12),
        SizedBox(
          height: 118,
          child: data.categories.isEmpty
              ? const Text(
                  'Categories show up once the menu is published.',
                  style: TextStyle(color: BrandColors.muted),
                )
              : ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    for (final category in data.categories)
                      CategoryChip(
                        category: category,
                        selected: false,
                        onTap: () => onCategory?.call(category.slug),
                      ),
                  ],
                ),
        ),
        if (data.special != null) ...[
          const SizedBox(height: 8),
          _Promo(
            product: data.special!,
            onOpen: () => onProduct(data.special!),
          ),
        ],
        for (final block in [
          ('Popular now', data.popular),
          ('Best sellers', data.bestsellers),
          ('New arrivals', data.arrivals),
        ])
          if (block.$2.isNotEmpty) ...[
            const SizedBox(height: 22),
            SectionTitle(block.$1, action: 'View all', onAction: onMenu),
            const SizedBox(height: 8),
            _Grid(products: block.$2, onProduct: onProduct, onAdd: onAdd),
          ],
      ],
    );
    if (onRefresh == null) return body;
    return RefreshIndicator(
      color: BrandColors.orange,
      onRefresh: onRefresh!,
      child: body,
    );
  }
}

class _CartButton extends StatelessWidget {
  const _CartButton({required this.count, this.onTap});

  final int count;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return IconButton(
      onPressed: onTap,
      icon: Badge(
        isLabelVisible: count > 0,
        label: Text('$count'),
        backgroundColor: BrandColors.orange,
        textColor: BrandColors.ink,
        child: const Icon(Icons.shopping_bag_outlined),
      ),
    );
  }
}

class _Promo extends StatelessWidget {
  const _Promo({required this.product, required this.onOpen});

  final Product product;
  final VoidCallback onOpen;

  @override
  Widget build(BuildContext context) {
    return Panel(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'LIMITED TIME OFFER',
            style: TextStyle(
              color: BrandColors.orange,
              fontWeight: FontWeight.w700,
              fontSize: 12,
              letterSpacing: 0.8,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            product.name,
            style: const TextStyle(
              fontSize: 28,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.6,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            product.shortDescription,
            style: const TextStyle(color: BrandColors.muted),
          ),
          if (product.discountPercent > 0) ...[
            const SizedBox(height: 10),
            StatusBadge(
              label: '${product.discountPercent}% OFF',
              status: 'cancelled',
            ),
          ],
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(22),
            child: AspectRatio(
              aspectRatio: 16 / 10,
              child: FoodImage(url: product.imageUrl),
            ),
          ),
          const SizedBox(height: 12),
          PrimaryButton(label: 'Order now', onPressed: onOpen),
        ],
      ),
    );
  }
}

class _Grid extends StatelessWidget {
  const _Grid({required this.products, required this.onProduct, this.onAdd});

  final List<Product> products;
  final ValueChanged<Product> onProduct;
  final ValueChanged<Product>? onAdd;

  @override
  Widget build(BuildContext context) {
    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: products.length,
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        mainAxisSpacing: 14,
        crossAxisSpacing: 14,
        childAspectRatio: 0.62,
      ),
      itemBuilder: (context, index) {
        final product = products[index];
        return ProductCard(
          product: product,
          onOpen: () => onProduct(product),
          onAdd: onAdd == null ? null : () => onAdd!(product),
        );
      },
    );
  }
}

Future<void> openProduct(BuildContext context, String slug) {
  return Navigator.of(context)
      .push(MaterialPageRoute(builder: (_) => ProductScreen(slug: slug)));
}

Future<void> quickAdd(BuildContext context, Product product) async {
  final auth = context.read<AuthController>();
  if (!auth.isLoggedIn) {
    final ok = await Navigator.of(context)
        .push<bool>(MaterialPageRoute(builder: (_) => const AuthScreen()));
    if (ok != true || !context.mounted) return;
  }
  final message = await context.read<CartController>().add(
    productId: product.id,
  );
  if (!context.mounted) return;
  showFoodieMessage(context, message ?? '${product.name} added to cart');
}
