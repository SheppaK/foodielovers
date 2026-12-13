import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../data/repositories.dart';
import '../../models/models.dart';
import '../widgets/common.dart';

class OrderDetailScreen extends StatefulWidget {
  const OrderDetailScreen({
    super.key,
    required this.number,
    this.initial,
    this.autoRefresh = true,
  });

  final String number;
  final FoodOrder? initial;
  final bool autoRefresh;

  @override
  State<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends State<OrderDetailScreen> {
  FoodOrder? _order;
  Object? _error;
  bool _loading = true;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _order = widget.initial;
    _loading = widget.initial == null;
    if (widget.initial != null &&
        widget.initial!.steps.isNotEmpty &&
        !widget.autoRefresh) {
      return;
    }
    _load(silent: widget.initial != null);
    if (widget.autoRefresh) {
      _timer = Timer.periodic(
        const Duration(seconds: 12),
        (_) => _load(silent: true),
      );
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = _order == null;
        _error = null;
      });
    }
    try {
      final order = await context.read<OrderRepository>().detail(widget.number);
      if (!mounted) return;
      setState(() {
        _order = order;
        _loading = false;
        _error = null;
      });
      if (order.isFinal) {
        _timer?.cancel();
      }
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
    return Scaffold(
      appBar: AppBar(title: Text(widget.number)),
      body: _loading
          ? const LoadingState(label: 'Checking the order...')
          : _error != null && _order == null
          ? ErrorState(message: '$_error', onRetry: () => _load())
          : OrderDetailView(order: _order!, onRefresh: () => _load()),
    );
  }
}

class OrderDetailView extends StatelessWidget {
  const OrderDetailView({
    super.key,
    required this.order,
    required this.onRefresh,
  });

  final FoodOrder order;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final address = [
      order.addressLine,
      order.area,
      order.city,
    ].whereType<String>().where((part) => part.isNotEmpty).join(', ');
    return RefreshIndicator(
      color: BrandColors.orange,
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 28),
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  order.number,
                  style: const TextStyle(
                    fontSize: 26,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.5,
                  ),
                ),
              ),
              StatusBadge(label: order.statusLabel, status: order.status),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${order.orderTypeLabel} · ${order.preferredLabel ?? 'As soon as possible'}',
            style: const TextStyle(color: BrandColors.muted),
          ),
          if (!order.isFinal)
            const Padding(
              padding: EdgeInsets.only(top: 6),
              child: Text(
                'Status refreshes automatically. Pull to refresh now.',
                style: TextStyle(color: BrandColors.muted, fontSize: 12),
              ),
            ),
          const SizedBox(height: 16),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Status',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 14),
                if (order.steps.isEmpty)
                  Text(
                    order.statusLabel,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  )
                else
                  StatusTimeline(steps: order.steps),
                if (order.cancelledReason != null &&
                    order.cancelledReason!.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: Text(
                      order.cancelledReason!,
                      style: const TextStyle(color: Color(0xFFFFB4AC)),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Items',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                for (final item in order.items) ...[
                  MoneyRow('${item.quantity} × ${item.name}', item.lineLabel),
                  if (item.options.isNotEmpty)
                    Text(
                      item.options.map((option) => option.value).join(', '),
                      style: const TextStyle(
                        color: BrandColors.muted,
                        fontSize: 12,
                      ),
                    ),
                ],
                const Divider(color: BrandColors.line),
                if (order.subtotalLabel.isNotEmpty)
                  MoneyRow('Subtotal', order.subtotalLabel),
                if (order.deliveryLabel.isNotEmpty)
                  MoneyRow('Delivery', order.deliveryLabel),
                if (order.discountLabel.isNotEmpty)
                  MoneyRow('Discount', '-${order.discountLabel}'),
                MoneyRow('Total', order.totalLabel, strong: true),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Details',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                Text(
                  '${order.paymentLabel}${order.paymentStatusLabel == null ? '' : ' · ${order.paymentStatusLabel}'}',
                ),
                if (address.isNotEmpty)
                  Text(
                    address,
                    style: const TextStyle(color: BrandColors.muted),
                  ),
                if (order.deliveryInstructions != null)
                  Text(
                    order.deliveryInstructions!,
                    style: const TextStyle(color: BrandColors.muted),
                  ),
                if (order.driver != null)
                  Text(
                    'Driver: ${order.driver}',
                    style: const TextStyle(color: BrandColors.muted),
                  ),
                if (order.notes != null)
                  Text(
                    order.notes!,
                    style: const TextStyle(color: BrandColors.muted),
                  ),
                Text(
                  order.createdLabel,
                  style: const TextStyle(
                    color: BrandColors.muted,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
