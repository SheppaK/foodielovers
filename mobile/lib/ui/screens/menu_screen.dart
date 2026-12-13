import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../data/repositories.dart';
import '../../models/models.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'home_screen.dart';

class MenuScreen extends StatefulWidget {
  const MenuScreen({super.key});

  @override
  State<MenuScreen> createState() => _MenuScreenState();
}

class _MenuScreenState extends State<MenuScreen> {
  final _search = TextEditingController();
  Timer? _debounce;
  ShellController? _shell;
  List<Product> _products = [];
  List<Category> _categories = [];
  String? _category;
  String _sort = 'popular';
  bool _offers = false;
  int _page = 1;
  int _pages = 1;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;
  int _token = -1;

  @override
  void initState() {
    super.initState();
    final shell = context.read<ShellController>();
    _shell = shell;
    shell.addListener(_onShell);
    _applyShell(shell);
    _loadCategories();
    _load(reset: true);
  }

  @override
  void dispose() {
    _shell?.removeListener(_onShell);
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _onShell() {
    final shell = _shell;
    if (shell == null || shell.menuToken == _token) return;
    _applyShell(shell);
    _load(reset: true);
  }

  void _applyShell(ShellController shell) {
    _token = shell.menuToken;
    _category = shell.menuCategory;
    _offers = shell.menuOffers;
    _search.text = shell.menuQuery;
  }

  Future<void> _loadCategories() async {
    try {
      final data = await context.read<CatalogRepository>().bootstrap();
      if (!mounted) return;
      setState(() => _categories = data.categories);
    } catch (_) {
      // The menu grid still loads without the chip row.
    }
  }

  Future<void> _load({required bool reset}) async {
    final nextPage = reset ? 1 : _page + 1;
    setState(() {
      if (reset) {
        _loading = _products.isEmpty;
        _error = null;
      } else {
        _loadingMore = true;
      }
    });
    try {
      final result = await context.read<CatalogRepository>().menu(
        query: _search.text.trim(),
        category: _category,
        sort: _sort,
        offers: _offers,
        page: nextPage,
      );
      if (!mounted) return;
      setState(() {
        _page = result.page;
        _pages = result.pages;
        _products = reset
            ? result.products
            : [..._products, ...result.products];
        _loading = false;
        _loadingMore = false;
        _error = null;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  void _searchChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(
      const Duration(milliseconds: 350),
      () => _load(reset: true),
    );
  }

  @override
  Widget build(BuildContext context) {
    return MenuView(
      categories: _categories,
      products: _products,
      category: _category,
      sort: _sort,
      offers: _offers,
      loading: _loading,
      loadingMore: _loadingMore,
      hasMore: _page < _pages,
      error: _error?.toString(),
      searchController: _search,
      onSearch: _searchChanged,
      onRefresh: () => _load(reset: true),
      onLoadMore: () => _load(reset: false),
      onCategory: (slug) {
        setState(() => _category = _category == slug ? null : slug);
        _load(reset: true);
      },
      onSort: (value) {
        setState(() => _sort = value);
        _load(reset: true);
      },
      onOffers: (value) {
        setState(() => _offers = value);
        _load(reset: true);
      },
      onProduct: (product) => openProduct(context, product.slug),
      onAdd: (product) => quickAdd(context, product),
    );
  }
}

class MenuView extends StatelessWidget {
  const MenuView({
    super.key,
    required this.categories,
    required this.products,
    required this.sort,
    required this.offers,
    required this.loading,
    required this.loadingMore,
    required this.hasMore,
    required this.onSearch,
    required this.onRefresh,
    required this.onLoadMore,
    required this.onCategory,
    required this.onSort,
    required this.onOffers,
    required this.onProduct,
    this.category,
    this.error,
    this.searchController,
    this.onAdd,
  });

  final List<Category> categories;
  final List<Product> products;
  final String? category;
  final String sort;
  final bool offers;
  final bool loading;
  final bool loadingMore;
  final bool hasMore;
  final String? error;
  final TextEditingController? searchController;
  final ValueChanged<String> onSearch;
  final Future<void> Function() onRefresh;
  final VoidCallback onLoadMore;
  final ValueChanged<String> onCategory;
  final ValueChanged<String> onSort;
  final ValueChanged<bool> onOffers;
  final ValueChanged<Product> onProduct;
  final ValueChanged<Product>? onAdd;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: BrandColors.orange,
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          Text(
            offers ? 'Limited offers' : 'The menu',
            style: const TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.8,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            offers ? 'Today' : 'Foodie Lovers',
            style: const TextStyle(
              color: BrandColors.orange,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.6,
            ),
          ),
          const SizedBox(height: 14),
          TextField(
            controller: searchController,
            onChanged: onSearch,
            textInputAction: TextInputAction.search,
            decoration: const InputDecoration(
              hintText: 'Search the menu',
              prefixIcon: Icon(Icons.search, color: BrandColors.muted),
            ),
          ),
          const SizedBox(height: 12),
          SizedBox(
            height: 118,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                for (final item in categories)
                  CategoryChip(
                    category: item,
                    selected: category == item.slug,
                    onTap: () => onCategory(item.slug),
                  ),
              ],
            ),
          ),
          Row(
            children: [
              FilterChip(
                label: const Text('Offers'),
                selected: offers,
                onSelected: onOffers,
                selectedColor: BrandColors.orange,
                checkmarkColor: BrandColors.ink,
                labelStyle: TextStyle(
                  color: offers ? BrandColors.ink : BrandColors.text,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const Spacer(),
              DropdownButton<String>(
                value: sort,
                dropdownColor: BrandColors.card,
                underline: const SizedBox.shrink(),
                items: const [
                  DropdownMenuItem(value: 'popular', child: Text('Popular')),
                  DropdownMenuItem(
                    value: 'price_asc',
                    child: Text('Price: low'),
                  ),
                  DropdownMenuItem(
                    value: 'price_desc',
                    child: Text('Price: high'),
                  ),
                  DropdownMenuItem(value: 'newest', child: Text('Newest')),
                  DropdownMenuItem(value: 'rating', child: Text('Rating')),
                ],
                onChanged: (value) {
                  if (value != null) onSort(value);
                },
              ),
            ],
          ),
          if (loading)
            const Padding(
              padding: EdgeInsets.only(top: 48),
              child: LoadingState(label: 'Loading the menu...'),
            )
          else if (error != null && products.isEmpty)
            ErrorState(message: error!, onRetry: () => onRefresh())
          else if (products.isEmpty)
            const Padding(
              padding: EdgeInsets.only(top: 32),
              child: EmptyState(
                title: 'Nothing matches',
                body: 'Try another search or category.',
              ),
            )
          else ...[
            GridView.builder(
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
            ),
            if (hasMore)
              Padding(
                padding: const EdgeInsets.only(top: 16),
                child: loadingMore
                    ? const Center(
                        child: CircularProgressIndicator(
                          color: BrandColors.orange,
                        ),
                      )
                    : GhostButton(label: 'Load more', onPressed: onLoadMore),
              ),
          ],
        ],
      ),
    );
  }
}
