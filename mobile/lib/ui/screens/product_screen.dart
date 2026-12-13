import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../data/repositories.dart';
import '../../models/models.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';

class ProductScreen extends StatefulWidget {
  const ProductScreen({super.key, required this.slug, this.preview});

  final String slug;
  final Product? preview;

  @override
  State<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends State<ProductScreen> {
  Product? _product;
  Object? _error;
  bool _loading = true;
  int _qty = 1;
  bool _busy = false;
  final _notes = TextEditingController();
  final Map<int, Set<int>> _selected = {};

  @override
  void initState() {
    super.initState();
    if (widget.preview != null) {
      _product = widget.preview;
      _loading = false;
      _seed(widget.preview!);
      return;
    }
    _load();
  }

  @override
  void dispose() {
    _notes.dispose();
    super.dispose();
  }

  void _seed(Product product) {
    for (final option in product.options) {
      final defaults = option.values
          .where((value) => value.isDefault)
          .map((value) => value.id)
          .toSet();
      if (option.type == 'select') {
        if (defaults.isNotEmpty) {
          _selected[option.id] = {defaults.first};
        } else if (option.isRequired && option.values.isNotEmpty) {
          _selected[option.id] = {option.values.first.id};
        } else {
          _selected[option.id] = {};
        }
      } else if (option.type == 'multi') {
        _selected[option.id] = defaults;
      } else {
        _selected[option.id] = {};
      }
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = _product == null;
      _error = null;
    });
    try {
      final product = await context.read<CatalogRepository>().product(
        widget.slug,
      );
      if (!mounted) return;
      setState(() {
        _product = product;
        _loading = false;
        _seed(product);
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  List<int> _ids() {
    final ids = <int>[];
    for (final option in _product?.options ?? const <ProductOption>[]) {
      ids.addAll(_selected[option.id] ?? const {});
    }
    return ids;
  }

  String? _missingRequired() {
    final product = _product;
    if (product == null) return null;
    for (final option in product.options) {
      if (option.type == 'toggle' || !option.isRequired) continue;
      if ((_selected[option.id] ?? const {}).isEmpty) {
        return 'Choose a ${option.name}.';
      }
    }
    return null;
  }

  String _estimate() {
    final product = _product;
    if (product == null) return '';
    final base = double.tryParse(product.price) ?? 0;
    var extra = 0.0;
    for (final option in product.options) {
      for (final value in option.values) {
        if (_selected[option.id]?.contains(value.id) ?? false) {
          extra += double.tryParse(value.priceDelta) ?? 0;
        }
      }
    }
    final total = (base + extra) * _qty;
    final symbol = product.currencySymbol;
    final gap = RegExp(r'[A-Za-z]$').hasMatch(symbol) ? ' ' : '';
    return '$symbol$gap${total.toStringAsFixed(2)}';
  }

  Future<void> _add() async {
    final product = _product;
    if (product == null) return;
    final missing = _missingRequired();
    if (missing != null) {
      showFoodieMessage(context, missing);
      return;
    }
    if (!context.read<AuthController>().isLoggedIn) {
      final ok = await Navigator.of(context)
          .push<bool>(MaterialPageRoute(builder: (_) => const AuthScreen()));
      if (ok != true || !mounted) return;
    }
    setState(() => _busy = true);
    final message = await context.read<CartController>().add(
      productId: product.id,
      quantity: _qty,
      optionValueIds: _ids(),
      instructions: _notes.text.trim(),
    );
    if (!mounted) return;
    setState(() => _busy = false);
    showFoodieMessage(context, message ?? '${product.name} added to cart');
    if (message == null) Navigator.of(context).maybePop();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.of(context).maybePop(),
        ),
      ),
      body: _loading
          ? const LoadingState()
          : _error != null && _product == null
          ? ErrorState(message: '$_error', onRetry: _load)
          : ProductView(
              product: _product!,
              quantity: _qty,
              estimate: _estimate(),
              busy: _busy,
              notes: _notes,
              selected: _selected,
              onQuantity: (value) => setState(() => _qty = value.clamp(1, 20)),
              onToggle: (option, valueId, on) {
                setState(() {
                  final current = {...(_selected[option.id] ?? <int>{})};
                  if (option.type == 'select') {
                    _selected[option.id] = on ? {valueId} : {};
                  } else if (on) {
                    current.add(valueId);
                    _selected[option.id] = current;
                  } else {
                    current.remove(valueId);
                    _selected[option.id] = current;
                  }
                });
              },
              onAdd: _product!.available ? _add : null,
            ),
    );
  }
}

class ProductView extends StatelessWidget {
  const ProductView({
    super.key,
    required this.product,
    required this.quantity,
    required this.estimate,
    required this.busy,
    required this.notes,
    required this.selected,
    required this.onQuantity,
    required this.onToggle,
    required this.onAdd,
  });

  final Product product;
  final int quantity;
  final String estimate;
  final bool busy;
  final TextEditingController notes;
  final Map<int, Set<int>> selected;
  final ValueChanged<int> onQuantity;
  final void Function(ProductOption option, int valueId, bool on) onToggle;
  final VoidCallback? onAdd;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 28),
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(28),
          child: AspectRatio(
            aspectRatio: 1,
            child: FoodImage(url: product.imageUrl),
          ),
        ),
        const SizedBox(height: 16),
        Panel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                product.categoryName.toUpperCase(),
                style: const TextStyle(
                  color: BrandColors.orange,
                  fontWeight: FontWeight.w700,
                  fontSize: 12,
                  letterSpacing: 0.8,
                ),
              ),
              const SizedBox(height: 6),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      product.name,
                      style: const TextStyle(
                        fontSize: 28,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.6,
                      ),
                    ),
                  ),
                  Text(
                    product.priceLabel,
                    style: const TextStyle(
                      fontWeight: FontWeight.w700,
                      fontSize: 16,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                product.description.isEmpty
                    ? product.shortDescription
                    : product.description,
                style: const TextStyle(color: BrandColors.muted, height: 1.45),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (product.spiceLevel > 0)
                    const StatusBadge(label: 'Spicy', status: 'pending'),
                  if (product.ratingCount > 0)
                    Text(
                      '★ ${product.ratingAvg} (${product.ratingCount})',
                      style: const TextStyle(color: BrandColors.orange),
                    ),
                  StatusBadge(
                    label: product.available ? 'Available' : 'Sold out',
                    status: product.available ? 'delivered' : 'cancelled',
                  ),
                  StatusBadge(
                    label: '${product.prepMinutes} min',
                    status: 'pending',
                  ),
                ],
              ),
              if (!product.available)
                const Padding(
                  padding: EdgeInsets.only(top: 16),
                  child: Text('This one is off the menu tonight.'),
                )
              else ...[
                const SizedBox(height: 8),
                const Text(
                  'Customize',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                for (final option in product.options) ...[
                  const SizedBox(height: 14),
                  Text.rich(
                    TextSpan(
                      style: const TextStyle(fontWeight: FontWeight.w700),
                      children: [
                        TextSpan(text: option.name),
                        if (option.isRequired)
                          const TextSpan(
                            text: '  Required',
                            style: TextStyle(
                              color: BrandColors.muted,
                              fontWeight: FontWeight.w500,
                              fontSize: 12,
                            ),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 8),
                  if (option.type == 'toggle' && option.values.isNotEmpty)
                    _Toggle(
                      label:
                          '${option.values.first.name}  +${option.values.first.priceLabel}',
                      on:
                          selected[option.id]?.contains(
                            option.values.first.id,
                          ) ??
                          false,
                      onChanged: (value) =>
                          onToggle(option, option.values.first.id, value),
                    )
                  else
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        for (final value in option.values)
                          ChoiceChip(
                            label: Text(
                              double.tryParse(value.priceDelta) != null &&
                                      (double.tryParse(value.priceDelta) ?? 0) >
                                          0
                                  ? '${value.name} +${value.priceLabel}'
                                  : value.name,
                            ),
                            selected:
                                selected[option.id]?.contains(value.id) ??
                                false,
                            onSelected: (on) => onToggle(option, value.id, on),
                            selectedColor: BrandColors.orange,
                            backgroundColor: BrandColors.card2,
                            labelStyle: TextStyle(
                              color:
                                  (selected[option.id]?.contains(value.id) ??
                                      false)
                                  ? BrandColors.ink
                                  : BrandColors.text,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                      ],
                    ),
                ],
                const SizedBox(height: 16),
                TextField(
                  controller: notes,
                  maxLength: 300,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Special instructions',
                    hintText: 'No onion, extra napkins, leave at the door',
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    _Qty(quantity: quantity, onChanged: onQuantity),
                    const SizedBox(width: 12),
                    Expanded(
                      child: PrimaryButton(
                        label: 'Add to cart  $estimate',
                        onPressed: onAdd,
                        busy: busy,
                      ),
                    ),
                  ],
                ),
              ],
            ],
          ),
        ),
        if (product.reviews.isNotEmpty) ...[
          const SizedBox(height: 22),
          const SectionTitle('Reviews'),
          const SizedBox(height: 8),
          for (final review in product.reviews)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Panel(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      review.author,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                    Text(
                      '★ ${review.rating}',
                      style: const TextStyle(color: BrandColors.orange),
                    ),
                    const SizedBox(height: 6),
                    Text(review.comment),
                  ],
                ),
              ),
            ),
        ],
      ],
    );
  }
}

class _Qty extends StatelessWidget {
  const _Qty({required this.quantity, required this.onChanged});

  final int quantity;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: BrandColors.card2,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        children: [
          IconButton(
            onPressed: () => onChanged(quantity - 1),
            icon: const Icon(Icons.remove),
          ),
          Text(
            '$quantity',
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
          IconButton(
            onPressed: () => onChanged(quantity + 1),
            icon: const Icon(Icons.add),
          ),
        ],
      ),
    );
  }
}

class _Toggle extends StatelessWidget {
  const _Toggle({
    required this.label,
    required this.on,
    required this.onChanged,
  });

  final String label;
  final bool on;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
      decoration: BoxDecoration(
        color: BrandColors.card2,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Row(
        children: [
          Expanded(child: Text(label)),
          Switch(
            value: on,
            activeThumbColor: BrandColors.ink,
            activeTrackColor: BrandColors.orange,
            onChanged: onChanged,
          ),
        ],
      ),
    );
  }
}
