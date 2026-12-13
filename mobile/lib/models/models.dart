import '../core/api_config.dart';

int asInt(dynamic value) => value is int ? value : int.tryParse('$value') ?? 0;

bool asBool(dynamic value) => value == true || value == 1 || value == '1';

String asStr(dynamic value) => value == null ? '' : '$value';

String? asStrOrNull(dynamic value) {
  if (value == null) return null;
  final text = '$value';
  return text.isEmpty ? null : text;
}

Map<String, dynamic> asMap(dynamic value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return Map<String, dynamic>.from(value);
  return {};
}

List<Map<String, dynamic>> asMapList(dynamic value) {
  if (value is! List) return [];
  return value.map(asMap).toList();
}

class UserAccount {
  const UserAccount({
    required this.id,
    required this.firstName,
    required this.lastName,
    required this.email,
    required this.phone,
    required this.emailVerified,
  });

  final int id;
  final String firstName;
  final String lastName;
  final String email;
  final String phone;
  final bool emailVerified;

  String get name => '$firstName $lastName'.trim();

  factory UserAccount.fromJson(Map<String, dynamic> json) {
    return UserAccount(
      id: asInt(json['id']),
      firstName: asStr(json['first_name']),
      lastName: asStr(json['last_name']),
      email: asStr(json['email']),
      phone: asStr(json['phone']),
      emailVerified: asBool(json['email_verified']),
    );
  }
}

class BusinessInfo {
  const BusinessInfo({
    required this.name,
    required this.tagline,
    required this.about,
    required this.phone,
    required this.currencySymbol,
    required this.minOrderLabel,
    required this.deliveryFeeLabel,
    required this.freeDeliveryLabel,
    this.logoUrl,
    this.taxRate = '0',
    this.taxLabel = 'Tax',
    this.taxIncluded = false,
  });

  final String name;
  final String tagline;
  final String about;
  final String phone;
  final String currencySymbol;
  final String minOrderLabel;
  final String deliveryFeeLabel;
  final String freeDeliveryLabel;
  final String? logoUrl;
  final String taxRate;
  final String taxLabel;
  final bool taxIncluded;

  factory BusinessInfo.fromJson(Map<String, dynamic> json) {
    return BusinessInfo(
      name: asStr(json['name']).isEmpty ? 'Foodie Lovers' : asStr(json['name']),
      tagline: asStr(json['tagline']).isEmpty
          ? 'Good Food, Good Mood'
          : asStr(json['tagline']),
      about: asStr(json['about']),
      phone: asStr(json['phone']),
      currencySymbol: asStr(json['currency_symbol']).isEmpty
          ? 'K'
          : asStr(json['currency_symbol']),
      minOrderLabel: asStr(json['min_order_label']),
      deliveryFeeLabel: asStr(json['delivery_fee_label']),
      freeDeliveryLabel: asStr(json['free_delivery_label']),
      logoUrl: asStrOrNull(resolveMediaUrl(asStrOrNull(json['logo_url']))),
      taxRate: asStr(json['tax_rate']).isEmpty ? '0' : asStr(json['tax_rate']),
      taxLabel: asStr(json['tax_label']).isEmpty
          ? 'Tax'
          : asStr(json['tax_label']),
      taxIncluded: asBool(json['tax_included']),
    );
  }

  static const fallback = BusinessInfo(
    name: 'Foodie Lovers',
    tagline: 'Good Food, Good Mood',
    about: '',
    phone: '',
    currencySymbol: 'K',
    minOrderLabel: 'K 5.00',
    deliveryFeeLabel: 'K 2.50',
    freeDeliveryLabel: 'K 25.00',
  );
}

class Category {
  const Category({
    required this.id,
    required this.name,
    required this.slug,
    required this.description,
    required this.icon,
    this.imageUrl,
  });

  final int id;
  final String name;
  final String slug;
  final String description;
  final String icon;
  final String? imageUrl;

  factory Category.fromJson(Map<String, dynamic> json) {
    return Category(
      id: asInt(json['id']),
      name: asStr(json['name']),
      slug: asStr(json['slug']),
      description: asStr(json['description']),
      icon: asStr(json['icon']),
      imageUrl: asStrOrNull(resolveMediaUrl(asStrOrNull(json['image_url']))),
    );
  }
}

class OptionValue {
  const OptionValue({
    required this.id,
    required this.name,
    required this.priceDelta,
    required this.priceLabel,
    required this.isDefault,
  });

  final int id;
  final String name;
  final String priceDelta;
  final String priceLabel;
  final bool isDefault;

  factory OptionValue.fromJson(Map<String, dynamic> json) {
    return OptionValue(
      id: asInt(json['id']),
      name: asStr(json['name']),
      priceDelta: asStr(json['price_delta']),
      priceLabel: asStr(json['price_label']),
      isDefault: asBool(json['is_default']),
    );
  }
}

class ProductOption {
  const ProductOption({
    required this.id,
    required this.name,
    required this.type,
    required this.isRequired,
    required this.values,
  });

  final int id;
  final String name;
  final String type;
  final bool isRequired;
  final List<OptionValue> values;

  factory ProductOption.fromJson(Map<String, dynamic> json) {
    return ProductOption(
      id: asInt(json['id']),
      name: asStr(json['name']),
      type: asStr(json['type']),
      isRequired: asBool(json['is_required']),
      values: asMapList(json['values']).map(OptionValue.fromJson).toList(),
    );
  }
}

class ReviewItem {
  const ReviewItem({
    required this.id,
    required this.author,
    required this.rating,
    required this.comment,
    required this.createdLabel,
  });

  final int id;
  final String author;
  final int rating;
  final String comment;
  final String createdLabel;

  factory ReviewItem.fromJson(Map<String, dynamic> json) {
    return ReviewItem(
      id: asInt(json['id']),
      author: asStr(json['author']),
      rating: asInt(json['rating']),
      comment: asStr(json['comment']),
      createdLabel: asStr(json['created_label']),
    );
  }
}

class Product {
  const Product({
    required this.id,
    required this.name,
    required this.slug,
    required this.shortDescription,
    required this.price,
    required this.priceLabel,
    required this.discountPercent,
    required this.imageUrl,
    required this.categoryName,
    required this.categorySlug,
    required this.ratingCount,
    required this.prepMinutes,
    required this.spiceLevel,
    required this.available,
    this.comparePrice,
    this.compareLabel,
    this.ratingAvg,
    this.description = '',
    this.currencySymbol = 'K',
    this.options = const [],
    this.reviews = const [],
    this.related = const [],
  });

  final int id;
  final String name;
  final String slug;
  final String shortDescription;
  final String description;
  final String price;
  final String? comparePrice;
  final String priceLabel;
  final String? compareLabel;
  final int discountPercent;
  final String imageUrl;
  final String categoryName;
  final String categorySlug;
  final String? ratingAvg;
  final int ratingCount;
  final int prepMinutes;
  final int spiceLevel;
  final bool available;
  final String currencySymbol;
  final List<ProductOption> options;
  final List<ReviewItem> reviews;
  final List<Product> related;

  factory Product.fromJson(Map<String, dynamic> json) {
    return Product(
      id: asInt(json['id']),
      name: asStr(json['name']),
      slug: asStr(json['slug']),
      shortDescription: asStr(json['short_description']),
      description: asStr(json['description']),
      price: asStr(json['price']),
      comparePrice: asStrOrNull(json['compare_price']),
      priceLabel: asStr(json['price_label']),
      compareLabel: asStrOrNull(json['compare_label']),
      discountPercent: asInt(json['discount_percent']),
      imageUrl: resolveMediaUrl(asStr(json['image_url'])),
      categoryName: asStr(json['category_name']),
      categorySlug: asStr(json['category_slug']),
      ratingAvg: asStrOrNull(json['rating_avg']),
      ratingCount: asInt(json['rating_count']),
      prepMinutes: asInt(json['prep_time_minutes']),
      spiceLevel: asInt(json['spice_level']),
      available: json['is_available'] == null
          ? true
          : asBool(json['is_available']),
      currencySymbol: asStr(json['currency_symbol']).isEmpty
          ? 'K'
          : asStr(json['currency_symbol']),
      options: asMapList(json['options']).map(ProductOption.fromJson).toList(),
      reviews: asMapList(json['reviews']).map(ReviewItem.fromJson).toList(),
      related: asMapList(json['related']).map(Product.fromJson).toList(),
    );
  }
}

class BootstrapData {
  const BootstrapData({
    required this.business,
    required this.categories,
    required this.popular,
    required this.bestsellers,
    required this.arrivals,
    required this.offers,
    this.special,
  });

  final BusinessInfo business;
  final List<Category> categories;
  final Product? special;
  final List<Product> popular;
  final List<Product> bestsellers;
  final List<Product> arrivals;
  final List<Product> offers;

  factory BootstrapData.fromJson(Map<String, dynamic> json) {
    return BootstrapData(
      business: BusinessInfo.fromJson(asMap(json['business'])),
      categories: asMapList(json['categories']).map(Category.fromJson).toList(),
      special: json['special'] == null
          ? null
          : Product.fromJson(asMap(json['special'])),
      popular: asMapList(json['popular']).map(Product.fromJson).toList(),
      bestsellers: asMapList(json['bestsellers'])
          .map(Product.fromJson)
          .toList(),
      arrivals: asMapList(json['arrivals']).map(Product.fromJson).toList(),
      offers: asMapList(json['offers']).map(Product.fromJson).toList(),
    );
  }
}

class MenuPage {
  const MenuPage({
    required this.products,
    required this.total,
    required this.page,
    required this.pages,
  });

  final List<Product> products;
  final int total;
  final int page;
  final int pages;

  factory MenuPage.fromJson(Map<String, dynamic> json) {
    return MenuPage(
      products: asMapList(json['products']).map(Product.fromJson).toList(),
      total: asInt(json['total']),
      page: asInt(json['page']),
      pages: asInt(json['pages']),
    );
  }
}

class CartLine {
  const CartLine({
    required this.id,
    required this.productId,
    required this.name,
    required this.slug,
    required this.quantity,
    required this.included,
    required this.options,
    this.unitPrice,
    this.lineTotal,
    this.lineLabel,
    this.imageUrl,
    this.warning,
    this.instructions = '',
  });

  final int id;
  final int productId;
  final String name;
  final String slug;
  final int quantity;
  final String? unitPrice;
  final String? lineTotal;
  final String? lineLabel;
  final String? imageUrl;
  final bool included;
  final String? warning;
  final String instructions;
  final List<LineOption> options;

  factory CartLine.fromJson(Map<String, dynamic> json) {
    return CartLine(
      id: asInt(json['id']),
      productId: asInt(json['product_id']),
      name: asStr(json['name']),
      slug: asStr(json['slug']),
      quantity: asInt(json['quantity']),
      unitPrice: asStrOrNull(json['unit_price']),
      lineTotal: asStrOrNull(json['line_total']),
      lineLabel: asStrOrNull(json['line_label']),
      imageUrl: asStrOrNull(resolveMediaUrl(asStrOrNull(json['image_url']))),
      included: asBool(json['included']),
      warning: asStrOrNull(json['warning']),
      instructions: asStr(json['instructions']),
      options: asMapList(json['options']).map(LineOption.fromJson).toList(),
    );
  }
}

class LineOption {
  const LineOption({
    required this.name,
    required this.value,
    required this.priceDelta,
  });

  final String name;
  final String value;
  final String priceDelta;

  factory LineOption.fromJson(Map<String, dynamic> json) {
    return LineOption(
      name: asStr(json['name']),
      value: asStr(json['value']),
      priceDelta: asStr(json['price_delta']),
    );
  }
}

class CartData {
  const CartData({
    required this.orderType,
    required this.items,
    required this.count,
    required this.warnings,
    required this.subtotalLabel,
    required this.deliveryLabel,
    required this.discountLabel,
    required this.totalLabel,
    required this.total,
    required this.currencySymbol,
    this.couponCode,
    this.couponError,
  });

  final String orderType;
  final String? couponCode;
  final String? couponError;
  final List<CartLine> items;
  final int count;
  final List<String> warnings;
  final String subtotalLabel;
  final String deliveryLabel;
  final String discountLabel;
  final String totalLabel;
  final String total;
  final String currencySymbol;

  bool get isEmpty => items.isEmpty;

  factory CartData.fromJson(Map<String, dynamic> json) {
    final warnings = json['warnings'];
    return CartData(
      orderType: asStr(json['order_type']).isEmpty
          ? 'delivery'
          : asStr(json['order_type']),
      couponCode: asStrOrNull(json['coupon_code']),
      couponError: asStrOrNull(json['coupon_error']),
      items: asMapList(json['items']).map(CartLine.fromJson).toList(),
      count: asInt(json['count']),
      warnings: warnings is List
          ? warnings.map((item) => '$item').toList()
          : const [],
      subtotalLabel: asStr(json['subtotal_label']),
      deliveryLabel: asStr(json['delivery_label']),
      discountLabel: asStr(json['discount_label']),
      totalLabel: asStr(json['total_label']),
      total: asStr(json['total']),
      currencySymbol: asStr(json['currency_symbol']).isEmpty
          ? 'K'
          : asStr(json['currency_symbol']),
    );
  }
}

class Address {
  const Address({
    required this.id,
    required this.label,
    required this.recipientName,
    required this.phone,
    required this.addressLine,
    required this.city,
    this.area,
    required this.isDefault,
  });

  final int id;
  final String label;
  final String recipientName;
  final String phone;
  final String addressLine;
  final String city;
  final String? area;
  final bool isDefault;

  factory Address.fromJson(Map<String, dynamic> json) {
    return Address(
      id: asInt(json['id']),
      label: asStr(json['label']),
      recipientName: asStr(json['recipient_name']),
      phone: asStr(json['phone']),
      addressLine: asStr(json['address_line']),
      city: asStr(json['city']),
      area: asStrOrNull(json['area']),
      isDefault: asBool(json['is_default']),
    );
  }
}

class TimeSlot {
  const TimeSlot({required this.value, required this.label});

  final String value;
  final String label;

  factory TimeSlot.fromJson(Map<String, dynamic> json) {
    return TimeSlot(value: asStr(json['value']), label: asStr(json['label']));
  }
}

class PayMethod {
  const PayMethod({required this.key, required this.label});

  final String key;
  final String label;

  factory PayMethod.fromJson(Map<String, dynamic> json) {
    return PayMethod(key: asStr(json['key']), label: asStr(json['label']));
  }
}

class CheckoutBundle {
  const CheckoutBundle({
    required this.cart,
    required this.user,
    required this.addresses,
    required this.slots,
    required this.methods,
    required this.methodsByType,
    required this.business,
    required this.emailVerified,
  });

  final CartData cart;
  final UserAccount user;
  final List<Address> addresses;
  final List<TimeSlot> slots;
  final List<PayMethod> methods;
  final Map<String, List<PayMethod>> methodsByType;
  final BusinessInfo business;
  final bool emailVerified;

  CheckoutBundle copyWith({CartData? cart, List<PayMethod>? methods}) {
    return CheckoutBundle(
      cart: cart ?? this.cart,
      user: user,
      addresses: addresses,
      slots: slots,
      methods: methods ?? this.methods,
      methodsByType: methodsByType,
      business: business,
      emailVerified: emailVerified,
    );
  }

  factory CheckoutBundle.fromJson(Map<String, dynamic> json) {
    final byType = asMap(json['methods_by_type']);
    return CheckoutBundle(
      cart: CartData.fromJson(asMap(json['cart'])),
      user: UserAccount.fromJson(asMap(json['user'])),
      addresses: asMapList(json['addresses']).map(Address.fromJson).toList(),
      slots: asMapList(json['slots']).map(TimeSlot.fromJson).toList(),
      methods: asMapList(json['methods']).map(PayMethod.fromJson).toList(),
      methodsByType: {
        'delivery': asMapList(byType['delivery'])
            .map(PayMethod.fromJson)
            .toList(),
        'collection': asMapList(byType['collection'])
            .map(PayMethod.fromJson)
            .toList(),
      },
      business: BusinessInfo.fromJson(asMap(json['business'])),
      emailVerified: asBool(json['email_verified']),
    );
  }
}

class StatusStep {
  const StatusStep({
    required this.status,
    required this.label,
    required this.state,
    this.at,
    this.note,
  });

  final String status;
  final String label;
  final String state;
  final String? at;
  final String? note;

  factory StatusStep.fromJson(Map<String, dynamic> json) {
    return StatusStep(
      status: asStr(json['status']),
      label: asStr(json['label']),
      state: asStr(json['state']),
      at: asStrOrNull(json['at']),
      note: asStrOrNull(json['note']),
    );
  }
}

class OrderItem {
  const OrderItem({
    required this.name,
    required this.quantity,
    required this.lineLabel,
    required this.options,
    this.instructions,
  });

  final String name;
  final int quantity;
  final String lineLabel;
  final String? instructions;
  final List<LineOption> options;

  factory OrderItem.fromJson(Map<String, dynamic> json) {
    return OrderItem(
      name: asStr(json['name']),
      quantity: asInt(json['quantity']),
      lineLabel: asStr(json['line_label']),
      instructions: asStrOrNull(json['instructions']),
      options: asMapList(json['options']).map(LineOption.fromJson).toList(),
    );
  }
}

class FoodOrder {
  const FoodOrder({
    required this.number,
    required this.status,
    required this.statusLabel,
    required this.orderType,
    required this.orderTypeLabel,
    required this.totalLabel,
    required this.paymentLabel,
    required this.createdLabel,
    required this.itemQty,
    required this.isFinal,
    this.preferredLabel,
    this.firstName = '',
    this.lastName = '',
    this.phone = '',
    this.addressLine,
    this.city,
    this.area,
    this.deliveryInstructions,
    this.notes,
    this.cancelledReason,
    this.subtotalLabel = '',
    this.deliveryLabel = '',
    this.discountLabel = '',
    this.couponCode,
    this.items = const [],
    this.steps = const [],
    this.paymentStatusLabel,
    this.driver,
  });

  final String number;
  final String status;
  final String statusLabel;
  final String orderType;
  final String orderTypeLabel;
  final String totalLabel;
  final String paymentLabel;
  final String? preferredLabel;
  final String createdLabel;
  final int itemQty;
  final bool isFinal;
  final String firstName;
  final String lastName;
  final String phone;
  final String? addressLine;
  final String? city;
  final String? area;
  final String? deliveryInstructions;
  final String? notes;
  final String? cancelledReason;
  final String subtotalLabel;
  final String deliveryLabel;
  final String discountLabel;
  final String? couponCode;
  final List<OrderItem> items;
  final List<StatusStep> steps;
  final String? paymentStatusLabel;
  final String? driver;

  factory FoodOrder.fromJson(Map<String, dynamic> json) {
    final payment = asMap(json['payment']);
    return FoodOrder(
      number: asStr(json['order_number']),
      status: asStr(json['status']),
      statusLabel: asStr(json['status_label']),
      orderType: asStr(json['order_type']),
      orderTypeLabel: asStr(json['order_type_label']),
      totalLabel: asStr(json['total_label']),
      paymentLabel: asStr(json['payment_label']),
      preferredLabel: asStrOrNull(json['preferred_label']),
      createdLabel: asStr(json['created_label']),
      itemQty: asInt(json['item_qty']),
      isFinal: asBool(json['is_final']),
      firstName: asStr(json['first_name']),
      lastName: asStr(json['last_name']),
      phone: asStr(json['phone']),
      addressLine: asStrOrNull(json['address_line']),
      city: asStrOrNull(json['city']),
      area: asStrOrNull(json['area']),
      deliveryInstructions: asStrOrNull(json['delivery_instructions']),
      notes: asStrOrNull(json['notes']),
      cancelledReason: asStrOrNull(json['cancelled_reason']),
      subtotalLabel: asStr(json['subtotal_label']),
      deliveryLabel: asStr(json['delivery_label']),
      discountLabel: asStr(json['discount_label']),
      couponCode: asStrOrNull(json['coupon_code']),
      items: asMapList(json['items']).map(OrderItem.fromJson).toList(),
      steps: asMapList(json['steps']).map(StatusStep.fromJson).toList(),
      paymentStatusLabel: payment.isEmpty
          ? null
          : asStrOrNull(payment['status_label']),
      driver: asStrOrNull(json['driver']),
    );
  }
}

class AuthResult {
  const AuthResult({
    required this.token,
    required this.user,
    this.verifyUrl,
    this.message = '',
  });

  final String token;
  final UserAccount user;
  final String? verifyUrl;
  final String message;
}
