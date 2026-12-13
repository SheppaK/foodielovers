import 'package:material_ui/material_ui.dart';

import '../../core/api_config.dart';
import '../../core/brand.dart';
import '../../models/models.dart';

class Wordmark extends StatelessWidget {
  const Wordmark({super.key, this.compact = false});

  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: compact ? 36 : 42,
          height: compact ? 36 : 42,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            gradient: BrandColors.gradient,
            borderRadius: BorderRadius.circular(14),
          ),
          child: Text(
            'FL',
            style: TextStyle(
              color: BrandColors.ink,
              fontWeight: FontWeight.w800,
              fontSize: compact ? 14 : 16,
            ),
          ),
        ),
        const SizedBox(width: 10),
        Text.rich(
          TextSpan(
            style: TextStyle(
              fontFamily: 'Poppins',
              fontWeight: FontWeight.w700,
              fontSize: compact ? 16 : 18,
              letterSpacing: -0.4,
              color: BrandColors.text,
            ),
            children: const [
              TextSpan(text: 'Foodie '),
              TextSpan(
                text: 'Lovers',
                style: TextStyle(color: BrandColors.orange),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class FoodImage extends StatelessWidget {
  const FoodImage({super.key, required this.url, this.fit = BoxFit.cover});

  final String? url;
  final BoxFit fit;

  @override
  Widget build(BuildContext context) {
    final source = resolveMediaUrl(url);
    if (source.startsWith('asset:')) {
      return Image.asset(
        source.substring(6),
        fit: fit,
        width: double.infinity,
        height: double.infinity,
      );
    }
    if (source.isEmpty) return const _Plate();
    return Image.network(
      source,
      fit: fit,
      width: double.infinity,
      height: double.infinity,
      errorBuilder: (context, error, stackTrace) => const _Plate(),
      loadingBuilder: (context, child, progress) {
        if (progress == null) return child;
        return const _Plate(busy: true);
      },
    );
  }
}

class _Plate extends StatelessWidget {
  const _Plate({this.busy = false});

  final bool busy;

  @override
  Widget build(BuildContext context) {
    return ColoredBox(
      color: const Color(0xFF1C1C1C),
      child: Center(
        child: busy
            ? const SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: BrandColors.orange,
                ),
              )
            : const Icon(
                Icons.lunch_dining,
                color: BrandColors.orange,
                size: 36,
              ),
      ),
    );
  }
}

class StatusBadge extends StatelessWidget {
  const StatusBadge({super.key, required this.label, required this.status});

  final String label;
  final String status;

  @override
  Widget build(BuildContext context) {
    final color = switch (status) {
      'delivered' ||
      'ready_for_collection' ||
      'out_for_delivery' => const Color(0xFF8EE0B2),
      'cancelled' => const Color(0xFFFFB4AC),
      _ => BrandColors.orange,
    };
    final bg = switch (status) {
      'delivered' ||
      'ready_for_collection' ||
      'out_for_delivery' => const Color(0x2627AE60),
      'cancelled' => const Color(0x26E74C3C),
      _ => const Color(0x29F28C28),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontWeight: FontWeight.w700,
          fontSize: 12,
        ),
      ),
    );
  }
}

class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.title,
    required this.body,
    this.action,
  });

  final String title;
  final String body;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: BrandColors.orange.withValues(alpha: 0.16),
                borderRadius: BorderRadius.circular(24),
              ),
              child: const Icon(
                Icons.restaurant_menu,
                color: BrandColors.orange,
                size: 34,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              title,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Text(
              body,
              textAlign: TextAlign.center,
              style: const TextStyle(color: BrandColors.muted, height: 1.4),
            ),
            if (action != null) ...[const SizedBox(height: 18), action!],
          ],
        ),
      ),
    );
  }
}

class LoadingState extends StatelessWidget {
  const LoadingState({super.key, this.label = 'Loading the kitchen...'});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const CircularProgressIndicator(color: BrandColors.orange),
          const SizedBox(height: 14),
          Text(label, style: const TextStyle(color: BrandColors.muted)),
        ],
      ),
    );
  }
}

class ErrorState extends StatelessWidget {
  const ErrorState({super.key, required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return EmptyState(
      title: 'Something went wrong',
      body: message,
      action: PrimaryButton(label: 'Try again', onPressed: onRetry),
    );
  }
}

class SignInPrompt extends StatelessWidget {
  const SignInPrompt({
    super.key,
    required this.title,
    required this.body,
    required this.onSignIn,
  });

  final String title;
  final String body;
  final VoidCallback onSignIn;

  @override
  Widget build(BuildContext context) {
    return EmptyState(
      title: title,
      body: body,
      action: PrimaryButton(label: 'Sign in', onPressed: onSignIn),
    );
  }
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            text,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.4,
            ),
          ),
        ),
        if (action != null)
          TextButton(
            onPressed: onAction,
            child: Text(
              action!,
              style: const TextStyle(
                color: BrandColors.orange,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
      ],
    );
  }
}

class MoneyRow extends StatelessWidget {
  const MoneyRow(this.label, this.value, {super.key, this.strong = false});

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      color: strong ? BrandColors.text : BrandColors.muted,
      fontWeight: strong ? FontWeight.w700 : FontWeight.w500,
      fontSize: strong ? 18 : 14,
    );
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Expanded(child: Text(label, style: style)),
          Text(value, style: style),
        ],
      ),
    );
  }
}

class Panel extends StatelessWidget {
  const Panel({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(16),
  });

  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: BrandColors.card,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(24),
        side: const BorderSide(color: BrandColors.line),
      ),
      child: Padding(padding: padding, child: child),
    );
  }
}

IconData categoryIcon(String icon) {
  if (icon.contains('burger')) return Icons.lunch_dining;
  if (icon.contains('pizza')) return Icons.local_pizza_outlined;
  if (icon.contains('drumstick')) return Icons.kebab_dining;
  if (icon.contains('fries')) return Icons.dinner_dining;
  if (icon.contains('glass')) return Icons.local_drink_outlined;
  if (icon.contains('ice-cream')) return Icons.icecream_outlined;
  if (icon.contains('bowl')) return Icons.ramen_dining;
  return Icons.restaurant;
}

class CategoryChip extends StatelessWidget {
  const CategoryChip({
    super.key,
    required this.category,
    required this.selected,
    required this.onTap,
  });

  final Category category;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 10),
      child: Material(
        color: BrandColors.card,
        borderRadius: BorderRadius.circular(22),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(22),
          child: Container(
            width: 92,
            padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(22),
              border: Border.all(
                color: selected
                    ? BrandColors.orange.withValues(alpha: 0.7)
                    : BrandColors.line,
              ),
            ),
            child: Column(
              children: [
                Container(
                  width: 46,
                  height: 46,
                  decoration: BoxDecoration(
                    color: selected
                        ? BrandColors.orange.withValues(alpha: 0.16)
                        : BrandColors.card2,
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Icon(
                    categoryIcon(category.icon),
                    color: selected
                        ? BrandColors.orange
                        : const Color(0xFFD7D7D7),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  category.name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: selected ? BrandColors.text : BrandColors.muted,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class ProductCard extends StatelessWidget {
  const ProductCard({
    super.key,
    required this.product,
    required this.onOpen,
    this.onAdd,
  });

  final Product product;
  final VoidCallback onOpen;
  final VoidCallback? onAdd;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: BrandColors.card,
      borderRadius: BorderRadius.circular(22),
      child: InkWell(
        onTap: onOpen,
        borderRadius: BorderRadius.circular(22),
        child: Ink(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: BrandColors.line),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Expanded(
                child: ClipRRect(
                  borderRadius: const BorderRadius.vertical(
                    top: Radius.circular(22),
                  ),
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      FoodImage(url: product.imageUrl),
                      if (product.spiceLevel > 0 || product.discountPercent > 0)
                        Positioned(
                          left: 8,
                          top: 8,
                          child: StatusBadge(
                            label: product.discountPercent > 0
                                ? '${product.discountPercent}% off'
                                : 'Spicy',
                            status: product.discountPercent > 0
                                ? 'pending'
                                : 'pending',
                          ),
                        ),
                    ],
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      product.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      product.shortDescription,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: BrandColors.muted,
                        fontSize: 12,
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: Text.rich(
                            TextSpan(
                              children: [
                                TextSpan(
                                  text: product.priceLabel,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                if (product.compareLabel != null)
                                  TextSpan(
                                    text: '  ${product.compareLabel}',
                                    style: const TextStyle(
                                      color: BrandColors.muted,
                                      fontSize: 12,
                                      decoration: TextDecoration.lineThrough,
                                    ),
                                  ),
                              ],
                            ),
                          ),
                        ),
                        if (product.available && onAdd != null)
                          _Plus(onPressed: onAdd!)
                        else if (!product.available)
                          const Text(
                            'Sold out',
                            style: TextStyle(
                              color: BrandColors.muted,
                              fontSize: 12,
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
    );
  }
}

class _Plus extends StatelessWidget {
  const _Plus({required this.onPressed});

  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.transparent,
      shape: const CircleBorder(),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: onPressed,
        child: Ink(
          width: 36,
          height: 36,
          decoration: const BoxDecoration(
            shape: BoxShape.circle,
            gradient: BrandColors.gradient,
          ),
          child: const Icon(Icons.add, color: BrandColors.ink, size: 20),
        ),
      ),
    );
  }
}

class StatusTimeline extends StatelessWidget {
  const StatusTimeline({super.key, required this.steps});

  final List<StatusStep> steps;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        for (var i = 0; i < steps.length; i++)
          _StepRow(step: steps[i], last: i == steps.length - 1),
      ],
    );
  }
}

class _StepRow extends StatelessWidget {
  const _StepRow({required this.step, required this.last});

  final StatusStep step;
  final bool last;

  @override
  Widget build(BuildContext context) {
    final current = step.state == 'current';
    final done = step.state == 'done' || current;
    final color = step.status == 'cancelled'
        ? BrandColors.danger
        : current
        ? BrandColors.orange
        : done
        ? BrandColors.success
        : const Color(0xFF555555);
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 28,
            child: Column(
              children: [
                Container(
                  width: 14,
                  height: 14,
                  margin: const EdgeInsets.only(top: 3),
                  decoration: BoxDecoration(
                    color: color,
                    shape: BoxShape.circle,
                    boxShadow: current
                        ? [
                            BoxShadow(
                              color: BrandColors.orange.withValues(alpha: 0.35),
                              blurRadius: 0,
                              spreadRadius: 4,
                            ),
                          ]
                        : null,
                  ),
                ),
                if (!last)
                  Expanded(child: Container(width: 1, color: BrandColors.line)),
              ],
            ),
          ),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: last ? 0 : 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    step.label,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  if (step.at != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(
                        step.note == null || step.note!.isEmpty
                            ? step.at!
                            : '${step.at} · ${step.note}',
                        style: const TextStyle(
                          color: BrandColors.muted,
                          fontSize: 12,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class FoodieNavBar extends StatelessWidget {
  const FoodieNavBar({
    super.key,
    required this.index,
    required this.cartCount,
    required this.onTap,
  });

  final int index;
  final int cartCount;
  final ValueChanged<int> onTap;

  @override
  Widget build(BuildContext context) {
    const items = [
      (Icons.home_rounded, 'Home'),
      (Icons.restaurant_menu, 'Menu'),
      (Icons.shopping_bag_outlined, 'Cart'),
      (Icons.receipt_long_outlined, 'Orders'),
      (Icons.person_outline, 'Account'),
    ];
    return Padding(
      padding: EdgeInsets.fromLTRB(
        12,
        0,
        12,
        12 + MediaQuery.paddingOf(context).bottom,
      ),
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: const Color(0xEB1C1C1C),
          borderRadius: BorderRadius.circular(22),
          border: Border.all(color: BrandColors.line),
        ),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
          child: Row(
            children: [
              for (var i = 0; i < items.length; i++)
                Expanded(
                  child: _NavItem(
                    icon: items[i].$1,
                    label: items[i].$2,
                    selected: index == i,
                    badge: i == 2 && cartCount > 0 ? cartCount : null,
                    onTap: () => onTap(i),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NavItem extends StatelessWidget {
  const _NavItem({
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
    this.badge,
  });

  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;
  final int? badge;

  @override
  Widget build(BuildContext context) {
    final color = selected ? BrandColors.orange : BrandColors.muted;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 6),
        decoration: BoxDecoration(
          color: selected
              ? BrandColors.orange.withValues(alpha: 0.1)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(16),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(icon, color: color, size: 22),
                if (badge != null)
                  Positioned(
                    right: -10,
                    top: -6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5),
                      constraints: const BoxConstraints(
                        minWidth: 16,
                        minHeight: 16,
                      ),
                      decoration: const BoxDecoration(
                        color: BrandColors.orange,
                        borderRadius: BorderRadius.all(Radius.circular(99)),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        badge! > 99 ? '99' : '${badge!}',
                        style: const TextStyle(
                          color: BrandColors.ink,
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(
                color: color,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
