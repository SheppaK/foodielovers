import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/api_client.dart';
import '../../core/brand.dart';
import '../../core/validators.dart';
import '../../data/repositories.dart';
import '../../models/models.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'order_detail_screen.dart';

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key, this.preview});

  final CheckoutBundle? preview;

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _form = GlobalKey<FormState>();
  CheckoutBundle? _bundle;
  Object? _error;
  bool _loading = true;
  bool _busy = false;
  String? _banner;
  String _type = 'delivery';
  String _method = '';
  String _slot = 'ASAP';
  int? _addressId;
  bool _saveAddress = false;

  late final TextEditingController _first;
  late final TextEditingController _last;
  late final TextEditingController _email;
  late final TextEditingController _phone;
  late final TextEditingController _line;
  late final TextEditingController _city;
  late final TextEditingController _area;
  late final TextEditingController _instructions;
  late final TextEditingController _notes;

  @override
  void initState() {
    super.initState();
    final user = widget.preview?.user ?? context.read<AuthController>().user;
    _first = TextEditingController(text: user?.firstName ?? '');
    _last = TextEditingController(text: user?.lastName ?? '');
    _email = TextEditingController(text: user?.email ?? '');
    _phone = TextEditingController(text: user?.phone ?? '');
    _line = TextEditingController();
    _city = TextEditingController();
    _area = TextEditingController();
    _instructions = TextEditingController();
    _notes = TextEditingController();
    if (widget.preview != null) {
      _apply(widget.preview!);
      _loading = false;
      return;
    }
    _load();
  }

  @override
  void dispose() {
    for (final controller in [
      _first,
      _last,
      _email,
      _phone,
      _line,
      _city,
      _area,
      _instructions,
      _notes,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  void _apply(CheckoutBundle bundle) {
    _bundle = bundle;
    _type = bundle.cart.orderType;
    _method = bundle.methods.isNotEmpty ? bundle.methods.first.key : '';
    _slot = bundle.slots.isNotEmpty ? bundle.slots.first.value : 'ASAP';
    final address =
        bundle.addresses
            .where((item) => item.isDefault)
            .cast<Address?>()
            .firstOrNull ??
        (bundle.addresses.isNotEmpty ? bundle.addresses.first : null);
    if (address != null) {
      _addressId = address.id;
      _line.text = address.addressLine;
      _city.text = address.city;
      _area.text = address.area ?? '';
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = _bundle == null;
      _error = null;
    });
    try {
      final bundle = await context.read<OrderRepository>().checkout();
      if (!mounted) return;
      setState(() {
        _apply(bundle);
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

  Future<void> _setType(String type) async {
    setState(() => _type = type);
    if (widget.preview != null) {
      final methods = _bundle?.methodsByType[type] ?? const <PayMethod>[];
      setState(() {
        _bundle = _bundle?.copyWith(methods: methods);
        if (methods.isNotEmpty &&
            !methods.any((method) => method.key == _method)) {
          _method = methods.first.key;
        }
      });
      return;
    }
    final message = await context.read<CartController>().setOrderType(type);
    if (!mounted) return;
    if (message != null) {
      showFoodieMessage(context, message);
      return;
    }
    final methods = _bundle?.methodsByType[type] ?? const <PayMethod>[];
    setState(() {
      final cart = context.read<CartController>().cart;
      _bundle = _bundle?.copyWith(cart: cart, methods: methods);
      if (methods.isNotEmpty && !methods.any((item) => item.key == _method)) {
        _method = methods.first.key;
      }
    });
  }

  Future<void> _place() async {
    final bundle = _bundle;
    if (bundle == null) return;
    if (!bundle.emailVerified) {
      setState(() => _banner = 'Verify your email before placing an order.');
      return;
    }
    if (!_form.currentState!.validate()) return;
    if (_type == 'delivery' && _addressId == null) {
      final lineError = FieldValidators.requiredText(
        _line.text,
        'Delivery address',
      );
      final cityError = FieldValidators.requiredText(_city.text, 'City');
      if (lineError != null || cityError != null) {
        setState(() => _banner = lineError ?? cityError);
        return;
      }
    }
    if (_method.isEmpty) {
      setState(() => _banner = 'Choose an available payment method.');
      return;
    }
    setState(() {
      _busy = true;
      _banner = null;
    });
    try {
      final placed = await context.read<OrderRepository>().place({
        'first_name': _first.text.trim(),
        'last_name': _last.text.trim(),
        'email': _email.text.trim(),
        'phone': _phone.text.trim(),
        'order_type': _type,
        'preferred_time': _slot,
        'payment_method': _method,
        'address_id': _addressId ?? 0,
        'address_line': _line.text.trim(),
        'city': _city.text.trim(),
        'area': _area.text.trim(),
        'delivery_instructions': _instructions.text.trim(),
        'notes': _notes.text.trim(),
        'save_address': _saveAddress,
      });
      if (!mounted) return;
      context.read<CartController>().clearLocal();
      final note = placed.warning ?? placed.message;
      showFoodieMessage(
        context,
        note.isEmpty ? 'Order ${placed.order.number} is in.' : note,
      );
      Navigator.of(context).popUntil((route) => route.isFirst);
      context.read<ShellController>().go(3);
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => OrderDetailScreen(
            number: placed.order.number,
            initial: placed.order,
          ),
        ),
      );
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _banner = error.message);
    } catch (error) {
      if (!mounted) return;
      setState(() => _banner = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _resend() async {
    final message = await context.read<AuthController>().resendVerification();
    if (!mounted) return;
    final url = context.read<AuthController>().verifyUrl;
    showFoodieMessage(
      context,
      message ??
          (url == null
              ? 'Verification email sent.'
              : 'Open the verify link from the account tab.'),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (widget.preview != null && _bundle != null) {
      return _scaffold(
        CheckoutView(
          bundle: _bundle!,
          formKey: _form,
          type: _type,
          method: _method,
          slot: _slot,
          addressId: _addressId,
          saveAddress: _saveAddress,
          banner: _banner,
          busy: _busy,
          first: _first,
          last: _last,
          email: _email,
          phone: _phone,
          line: _line,
          city: _city,
          area: _area,
          instructions: _instructions,
          notes: _notes,
          onType: _setType,
          onMethod: (value) => setState(() => _method = value),
          onSlot: (value) => setState(() => _slot = value),
          onAddress: (value) => setState(() => _addressId = value),
          onSave: (value) => setState(() => _saveAddress = value),
          onPlace: _place,
          onResend: _resend,
        ),
      );
    }
    return _scaffold(
      _loading
          ? const LoadingState(label: 'Preparing checkout...')
          : _error != null && _bundle == null
          ? ErrorState(message: '$_error', onRetry: _load)
          : CheckoutView(
              bundle: _bundle!,
              formKey: _form,
              type: _type,
              method: _method,
              slot: _slot,
              addressId: _addressId,
              saveAddress: _saveAddress,
              banner: _banner,
              busy: _busy,
              first: _first,
              last: _last,
              email: _email,
              phone: _phone,
              line: _line,
              city: _city,
              area: _area,
              instructions: _instructions,
              notes: _notes,
              onType: _setType,
              onMethod: (value) => setState(() => _method = value),
              onSlot: (value) => setState(() => _slot = value),
              onAddress: (value) => setState(() => _addressId = value),
              onSave: (value) => setState(() => _saveAddress = value),
              onPlace: _place,
              onResend: _resend,
            ),
    );
  }

  Widget _scaffold(Widget body) {
    return Scaffold(
      appBar: AppBar(title: const Text('Checkout')),
      body: body,
    );
  }
}

String _storeNote(BusinessInfo business) {
  final rate = double.tryParse(business.taxRate) ?? 0;
  final tax = rate <= 0
      ? ''
      : business.taxIncluded
      ? ' ${business.taxLabel} (${business.taxRate}%) is included in menu prices.'
      : ' Restaurant tax setting: ${business.taxLabel} ${business.taxRate}%.';
  return 'The total is calculated on the server when you place the order. '
      'Minimum order ${business.minOrderLabel}. '
      'Delivery is free over ${business.freeDeliveryLabel}.$tax';
}

class CheckoutView extends StatelessWidget {
  const CheckoutView({
    super.key,
    required this.bundle,
    required this.formKey,
    required this.type,
    required this.method,
    required this.slot,
    required this.addressId,
    required this.saveAddress,
    required this.busy,
    required this.first,
    required this.last,
    required this.email,
    required this.phone,
    required this.line,
    required this.city,
    required this.area,
    required this.instructions,
    required this.notes,
    required this.onType,
    required this.onMethod,
    required this.onSlot,
    required this.onAddress,
    required this.onSave,
    required this.onPlace,
    required this.onResend,
    this.banner,
  });

  final CheckoutBundle bundle;
  final GlobalKey<FormState> formKey;
  final String type;
  final String method;
  final String slot;
  final int? addressId;
  final bool saveAddress;
  final String? banner;
  final bool busy;
  final TextEditingController first;
  final TextEditingController last;
  final TextEditingController email;
  final TextEditingController phone;
  final TextEditingController line;
  final TextEditingController city;
  final TextEditingController area;
  final TextEditingController instructions;
  final TextEditingController notes;
  final ValueChanged<String> onType;
  final ValueChanged<String> onMethod;
  final ValueChanged<String> onSlot;
  final ValueChanged<int?> onAddress;
  final ValueChanged<bool> onSave;
  final VoidCallback onPlace;
  final VoidCallback onResend;

  @override
  Widget build(BuildContext context) {
    final methods = bundle.methodsByType[type] ?? bundle.methods;
    return Form(
      key: formKey,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 28),
        children: [
          const Wrap(
            spacing: 8,
            children: [
              StatusBadge(label: 'Cart', status: 'delivered'),
              StatusBadge(label: 'Details', status: 'pending'),
              StatusBadge(label: 'Payment', status: 'pending'),
            ],
          ),
          const SizedBox(height: 12),
          if (!bundle.emailVerified)
            Panel(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Confirm your email before checkout.',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 8),
                  GhostButton(
                    label: 'Resend verification',
                    onPressed: onResend,
                  ),
                ],
              ),
            ),
          if (banner != null) ...[
            const SizedBox(height: 12),
            Text(banner!, style: const TextStyle(color: Color(0xFFFFB4AC))),
          ],
          const SizedBox(height: 12),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Contact',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextFormField(
                        controller: first,
                        decoration: const InputDecoration(
                          labelText: 'First name',
                        ),
                        validator: (value) =>
                            FieldValidators.name(value, 'First name'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextFormField(
                        controller: last,
                        decoration: const InputDecoration(
                          labelText: 'Last name',
                        ),
                        validator: (value) =>
                            FieldValidators.name(value, 'Last name'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextFormField(
                  controller: email,
                  decoration: const InputDecoration(labelText: 'Email'),
                  keyboardType: TextInputType.emailAddress,
                  validator: FieldValidators.email,
                ),
                const SizedBox(height: 10),
                TextFormField(
                  controller: phone,
                  decoration: const InputDecoration(labelText: 'Phone'),
                  keyboardType: TextInputType.phone,
                  validator: FieldValidators.phone,
                ),
                const SizedBox(height: 16),
                const Text(
                  'Order type',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                SegmentedButton<String>(
                  segments: const [
                    ButtonSegment(value: 'delivery', label: Text('Delivery')),
                    ButtonSegment(
                      value: 'collection',
                      label: Text('Collection'),
                    ),
                  ],
                  selected: {type},
                  onSelectionChanged: (value) => onType(value.first),
                ),
                if (type == 'delivery') ...[
                  const SizedBox(height: 12),
                  if (bundle.addresses.isNotEmpty)
                    DropdownButtonFormField<int?>(
                      initialValue: addressId,
                      isExpanded: true,
                      dropdownColor: BrandColors.card,
                      decoration: const InputDecoration(
                        labelText: 'Saved address',
                      ),
                      items: [
                        const DropdownMenuItem(
                          value: null,
                          child: Text('Enter a new address'),
                        ),
                        for (final address in bundle.addresses)
                          DropdownMenuItem(
                            value: address.id,
                            child: Text(
                              '${address.label} · ${address.addressLine}',
                            ),
                          ),
                      ],
                      onChanged: onAddress,
                    ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: line,
                    decoration: const InputDecoration(
                      labelText: 'Delivery address',
                    ),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextFormField(
                          controller: city,
                          decoration: const InputDecoration(labelText: 'City'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextFormField(
                          controller: area,
                          decoration: const InputDecoration(labelText: 'Area'),
                        ),
                      ),
                    ],
                  ),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: saveAddress,
                    activeColor: BrandColors.orange,
                    title: const Text('Save this address'),
                    onChanged: (value) => onSave(value ?? false),
                  ),
                  TextFormField(
                    controller: instructions,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: 'Delivery instructions',
                    ),
                  ),
                ],
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: bundle.slots.any((item) => item.value == slot)
                      ? slot
                      : (bundle.slots.isEmpty
                            ? null
                            : bundle.slots.first.value),
                  isExpanded: true,
                  dropdownColor: BrandColors.card,
                  decoration: const InputDecoration(
                    labelText: 'Preferred time',
                  ),
                  items: [
                    for (final item in bundle.slots)
                      DropdownMenuItem(
                        value: item.value,
                        child: Text(item.label),
                      ),
                  ],
                  onChanged: (value) {
                    if (value != null) onSlot(value);
                  },
                ),
                const SizedBox(height: 16),
                const Text(
                  'Payment',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                if (methods.isEmpty)
                  const Text(
                    'No payment method is available for this order type.',
                    style: TextStyle(color: BrandColors.muted),
                  )
                else
                  RadioGroup<String>(
                    groupValue: method,
                    onChanged: (value) {
                      if (value != null) onMethod(value);
                    },
                    child: Column(
                      children: [
                        for (final item in methods)
                          RadioListTile<String>(
                            contentPadding: EdgeInsets.zero,
                            value: item.key,
                            activeColor: BrandColors.orange,
                            title: Text(item.label),
                          ),
                      ],
                    ),
                  ),
                TextFormField(
                  controller: notes,
                  maxLines: 2,
                  decoration: const InputDecoration(labelText: 'Order note'),
                ),
                const SizedBox(height: 8),
                PrimaryButton(
                  label: 'Place order',
                  onPressed: onPlace,
                  busy: busy,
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
                  'Order summary',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 8),
                for (final item in bundle.cart.items.where(
                  (item) => item.included,
                ))
                  MoneyRow(
                    '${item.quantity} × ${item.name}',
                    item.lineLabel ?? '',
                  ),
                const Divider(color: BrandColors.line),
                MoneyRow('Subtotal', bundle.cart.subtotalLabel),
                MoneyRow('Delivery', bundle.cart.deliveryLabel),
                MoneyRow('Discount', '-${bundle.cart.discountLabel}'),
                MoneyRow('Total', bundle.cart.totalLabel, strong: true),
                const SizedBox(height: 6),
                Text(
                  _storeNote(bundle.business),
                  style: const TextStyle(
                    color: BrandColors.muted,
                    fontSize: 12,
                    height: 1.4,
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
