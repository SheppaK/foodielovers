import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../models/models.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';
import 'checkout_screen.dart';

class CartScreen extends StatelessWidget {
  const CartScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthController>();
    final cartState = context.watch<CartController>();
    if (!auth.isLoggedIn) {
      return SignInPrompt(
        title: 'Your cart is waiting',
        body: 'Sign in to keep your order and check out.',
        onSignIn: () =>
            Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const AuthScreen())),
      );
    }
    if (cartState.loading && cartState.cart == null) {
      return const LoadingState(label: 'Loading your cart...');
    }
    if (cartState.error != null && cartState.cart == null) {
      return ErrorState(message: cartState.error!, onRetry: cartState.load);
    }
    final cart = cartState.cart;
    if (cart == null || cart.isEmpty) {
      return EmptyState(
        title: 'Cart is empty',
        body:
            'The menu is still hot. Add a burger, a pizza, or something sweet.',
        action: PrimaryButton(
          label: 'Browse the menu',
          onPressed: () => context.read<ShellController>().go(1),
        ),
      );
    }
    return CartView(
      cart: cart,
      onRefresh: cartState.load,
      onQuantity: (item, quantity) async {
        final message = await cartState.setQuantity(item.id, quantity);
        if (message != null && context.mounted) {
          showFoodieMessage(context, message);
        }
      },
      onRemove: (item) async {
        final message = await cartState.remove(item.id);
        if (message != null && context.mounted) {
          showFoodieMessage(context, message);
        }
      },
      onCoupon: (code) async {
        final message = code.isEmpty
            ? await cartState.clearCoupon()
            : await cartState.applyCoupon(code);
        if (message != null && context.mounted) {
          showFoodieMessage(context, message);
        }
      },
      onType: (type) async {
        final message = await cartState.setOrderType(type);
        if (message != null && context.mounted) {
          showFoodieMessage(context, message);
        }
      },
      onCheckout: () {
        Navigator.of(context)
            .push(MaterialPageRoute(builder: (_) => const CheckoutScreen()));
      },
    );
  }
}

class CartView extends StatelessWidget {
  const CartView({
    super.key,
    required this.cart,
    required this.onRefresh,
    required this.onQuantity,
    required this.onRemove,
    required this.onCoupon,
    required this.onType,
    required this.onCheckout,
  });

  final CartData cart;
  final Future<void> Function() onRefresh;
  final Future<void> Function(CartLine item, int quantity) onQuantity;
  final Future<void> Function(CartLine item) onRemove;
  final Future<void> Function(String code) onCoupon;
  final Future<void> Function(String type) onType;
  final VoidCallback onCheckout;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      color: BrandColors.orange,
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        children: [
          const Text(
            'Cart',
            style: TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.8,
            ),
          ),
          const SizedBox(height: 12),
          SegmentedButton<String>(
            segments: const [
              ButtonSegment(
                value: 'delivery',
                label: Text('Delivery'),
                icon: Icon(Icons.delivery_dining),
              ),
              ButtonSegment(
                value: 'collection',
                label: Text('Collection'),
                icon: Icon(Icons.storefront_outlined),
              ),
            ],
            selected: {cart.orderType},
            onSelectionChanged: (value) => onType(value.first),
            style: ButtonStyle(
              backgroundColor: WidgetStateProperty.resolveWith((states) {
                if (states.contains(WidgetState.selected)) {
                  return BrandColors.orange;
                }
                return BrandColors.card;
              }),
              foregroundColor: WidgetStateProperty.resolveWith((states) {
                if (states.contains(WidgetState.selected)) {
                  return BrandColors.ink;
                }
                return BrandColors.text;
              }),
            ),
          ),
          const SizedBox(height: 14),
          for (final item in cart.items)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Panel(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(16),
                      child: SizedBox(
                        width: 84,
                        height: 84,
                        child: FoodImage(url: item.imageUrl),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            item.name,
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          if (item.options.isNotEmpty)
                            Text(
                              item.options
                                  .map((option) => option.value)
                                  .where((value) => value.isNotEmpty)
                                  .join(', '),
                              style: const TextStyle(
                                color: BrandColors.muted,
                                fontSize: 12,
                              ),
                            ),
                          if (!item.included)
                            Text(
                              item.warning ?? 'Unavailable',
                              style: const TextStyle(
                                color: Color(0xFFFFB4AC),
                                fontSize: 12,
                              ),
                            ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              _MiniQty(
                                quantity: item.quantity,
                                onChanged: (value) => onQuantity(item, value),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  item.lineLabel ?? '',
                                  textAlign: TextAlign.end,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                              IconButton(
                                visualDensity: VisualDensity.compact,
                                padding: EdgeInsets.zero,
                                constraints: const BoxConstraints(
                                  minWidth: 32,
                                  minHeight: 32,
                                ),
                                onPressed: () => onRemove(item),
                                icon: const Icon(
                                  Icons.delete_outline,
                                  color: BrandColors.muted,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          if (cart.warnings.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Text(
                cart.warnings.join('\n'),
                style: const TextStyle(color: Color(0xFFFFB4AC)),
              ),
            ),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Coupon',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                _CouponBox(initial: cart.couponCode, onCoupon: onCoupon),
                if (cart.couponCode != null)
                  TextButton(
                    onPressed: () => onCoupon(''),
                    child: const Text('Remove coupon'),
                  ),
                if (cart.couponError != null)
                  Text(
                    cart.couponError!,
                    style: const TextStyle(
                      color: Color(0xFFFFB4AC),
                      fontSize: 12,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Panel(
            child: Column(
              children: [
                MoneyRow('Subtotal', cart.subtotalLabel),
                MoneyRow('Delivery', cart.deliveryLabel),
                MoneyRow('Discount', '-${cart.discountLabel}'),
                const Divider(color: BrandColors.line),
                MoneyRow('Total', cart.totalLabel, strong: true),
                const SizedBox(height: 12),
                PrimaryButton(label: 'Checkout', onPressed: onCheckout),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _CouponBox extends StatefulWidget {
  const _CouponBox({required this.initial, required this.onCoupon});

  final String? initial;
  final Future<void> Function(String code) onCoupon;

  @override
  State<_CouponBox> createState() => _CouponBoxState();
}

class _CouponBoxState extends State<_CouponBox> {
  late final TextEditingController _controller = TextEditingController(
    text: widget.initial ?? '',
  );

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: TextField(
            controller: _controller,
            textCapitalization: TextCapitalization.characters,
            decoration: const InputDecoration(hintText: 'SPICY20'),
          ),
        ),
        const SizedBox(width: 8),
        GhostButton(
          label: 'Apply',
          onPressed: () => widget.onCoupon(_controller.text.trim()),
        ),
      ],
    );
  }
}

class _MiniQty extends StatelessWidget {
  const _MiniQty({required this.quantity, required this.onChanged});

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
        mainAxisSize: MainAxisSize.min,
        children: [
          IconButton(
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
            onPressed: () => onChanged(quantity - 1),
            icon: const Icon(Icons.remove, size: 18),
          ),
          Text('$quantity'),
          IconButton(
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
            onPressed: () => onChanged(quantity + 1),
            icon: const Icon(Icons.add, size: 18),
          ),
        ],
      ),
    );
  }
}
