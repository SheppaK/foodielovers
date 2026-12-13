import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../data/repositories.dart';
import '../../models/models.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';
import 'order_detail_screen.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  List<FoodOrder> _orders = [];
  bool _loading = false;
  Object? _error;
  bool _loaded = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _maybeLoad());
  }

  void _maybeLoad() {
    if (!mounted) return;
    if (!context.read<AuthController>().isLoggedIn) return;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _orders.isEmpty;
      _error = null;
    });
    try {
      final orders = await context.read<OrderRepository>().list();
      if (!mounted) return;
      setState(() {
        _orders = orders;
        _loading = false;
        _loaded = true;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
        _loaded = true;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final loggedIn = context.watch<AuthController>().isLoggedIn;
    if (!loggedIn) {
      return SignInPrompt(
        title: 'Your orders',
        body: 'Sign in to see what is in the kitchen and follow each status.',
        onSignIn: () async {
          await Navigator.of(context)
              .push(MaterialPageRoute(builder: (_) => const AuthScreen()));
          if (!context.mounted) {
            return;
          }
          if (context.read<AuthController>().isLoggedIn) {
            _load();
          }
        },
      );
    }
    if (!_loaded && !_loading) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _load());
    }
    if (_loading && _orders.isEmpty) {
      return const LoadingState(label: 'Loading orders...');
    }
    if (_error != null && _orders.isEmpty) {
      return ErrorState(message: '$_error', onRetry: _load);
    }
    return OrdersView(
      orders: _orders,
      onRefresh: _load,
      onOpen: (order) async {
        await Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) =>
                OrderDetailScreen(number: order.number, initial: order),
          ),
        );
        if (mounted) _load();
      },
    );
  }
}

class OrdersView extends StatelessWidget {
  const OrdersView({
    super.key,
    required this.orders,
    required this.onRefresh,
    required this.onOpen,
  });

  final List<FoodOrder> orders;
  final Future<void> Function() onRefresh;
  final ValueChanged<FoodOrder> onOpen;

  @override
  Widget build(BuildContext context) {
    if (orders.isEmpty) {
      return RefreshIndicator(
        color: BrandColors.orange,
        onRefresh: onRefresh,
        child: ListView(
          children: [
            const SizedBox(height: 80),
            EmptyState(
              title: 'No orders yet',
              body: 'When you place an order, its status shows up here.',
              action: PrimaryButton(
                label: 'Browse the menu',
                onPressed: () => context.read<ShellController>().go(1),
              ),
            ),
          ],
        ),
      );
    }
    return RefreshIndicator(
      color: BrandColors.orange,
      onRefresh: onRefresh,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        itemCount: orders.length + 1,
        separatorBuilder: (context, index) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          if (index == 0) {
            return const Text(
              'Orders',
              style: TextStyle(
                fontSize: 32,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.8,
              ),
            );
          }
          final order = orders[index - 1];
          return Panel(
            child: InkWell(
              onTap: () => onOpen(order),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          order.number,
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
                      StatusBadge(
                        label: order.statusLabel,
                        status: order.status,
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    '${order.orderTypeLabel} · ${order.itemQty} items · ${order.createdLabel}',
                    style: const TextStyle(
                      color: BrandColors.muted,
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Text(
                        order.totalLabel,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      const Spacer(),
                      const Text(
                        'Track',
                        style: TextStyle(
                          color: BrandColors.orange,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const Icon(
                        Icons.chevron_right,
                        color: BrandColors.orange,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}
