import 'package:foodie_lovers/models/models.dart';

Product sampleProduct({
  int id = 1,
  String name = 'Spicy Chicken Burger',
  String slug = 'spicy-chicken-burger',
  String price = '6.49',
  String priceLabel = 'K 6.49',
  String image = 'asset:assets/images/burger-classic.jpg',
  String category = 'Burgers',
  int discount = 0,
  bool available = true,
  List<ProductOption> options = const [],
}) {
  return Product(
    id: id,
    name: name,
    slug: slug,
    shortDescription:
        'Crispy spicy chicken patty with fresh lettuce and house sauce.',
    description: 'A hot chicken burger with a crackling crust, cool lettuce, and a sauce that lingers.',
    price: price,
    priceLabel: priceLabel,
    discountPercent: discount,
    imageUrl: image,
    categoryName: category,
    categorySlug: category.toLowerCase(),
    ratingAvg: '4.8',
    ratingCount: 24,
    prepMinutes: 15,
    spiceLevel: 2,
    available: available,
    options: options,
  );
}

BootstrapData sampleBootstrap() {
  return BootstrapData(
    business: BusinessInfo.fallback,
    categories: const [
      Category(
        id: 1,
        name: 'Burgers',
        slug: 'burgers',
        description: '',
        icon: 'fa-solid fa-burger',
      ),
      Category(
        id: 2,
        name: 'Pizza',
        slug: 'pizza',
        description: '',
        icon: 'fa-solid fa-pizza-slice',
      ),
      Category(
        id: 3,
        name: 'Chicken',
        slug: 'chicken',
        description: '',
        icon: 'fa-solid fa-drumstick-bite',
      ),
      Category(
        id: 4,
        name: 'Fries',
        slug: 'fries',
        description: '',
        icon: 'fa-solid fa-french-fries',
      ),
      Category(
        id: 5,
        name: 'Drinks',
        slug: 'drinks',
        description: '',
        icon: 'fa-solid fa-glass-water',
      ),
      Category(
        id: 6,
        name: 'Desserts',
        slug: 'desserts',
        description: '',
        icon: 'fa-solid fa-ice-cream',
      ),
    ],
    special: sampleProduct(
      discount: 20,
      image: 'asset:assets/images/hero-burger.jpg',
    ),
    popular: [
      sampleProduct(),
      sampleProduct(
        id: 2,
        name: 'Margherita Pizza',
        slug: 'pizza-margherita',
        priceLabel: 'K 9.50',
        image: 'asset:assets/images/pizza-margherita.jpg',
        category: 'Pizza',
      ),
      sampleProduct(
        id: 3,
        name: 'Crispy Wings',
        slug: 'wings',
        priceLabel: 'K 7.25',
        image: 'asset:assets/images/chicken-wings.jpg',
        category: 'Chicken',
      ),
      sampleProduct(
        id: 4,
        name: 'Salted Fries',
        slug: 'fries',
        priceLabel: 'K 3.00',
        image: 'asset:assets/images/fries.jpg',
        category: 'Fries',
      ),
    ],
    bestsellers: [
      sampleProduct(
        id: 5,
        name: 'Mango Cooler',
        slug: 'mango',
        priceLabel: 'K 2.80',
        image: 'asset:assets/images/drink-mango.jpg',
        category: 'Drinks',
      ),
    ],
    arrivals: const [],
    offers: [
      sampleProduct(
        id: 6,
        name: 'Lava Cake',
        slug: 'lava',
        priceLabel: 'K 4.50',
        discount: 15,
        image: 'asset:assets/images/dessert-lava.jpg',
        category: 'Desserts',
      ),
    ],
  );
}

CartData sampleCart() {
  return CartData(
    orderType: 'delivery',
    couponCode: null,
    items: [
      CartLine(
        id: 10,
        productId: 1,
        name: 'Spicy Chicken Burger',
        slug: 'spicy-chicken-burger',
        quantity: 2,
        included: true,
        lineLabel: 'K 12.98',
        imageUrl: 'asset:assets/images/burger-classic.jpg',
        options: const [
          LineOption(name: 'Size', value: 'Regular', priceDelta: '0.00'),
        ],
      ),
      CartLine(
        id: 11,
        productId: 4,
        name: 'Salted Fries',
        slug: 'fries',
        quantity: 1,
        included: true,
        lineLabel: 'K 3.00',
        imageUrl: 'asset:assets/images/fries.jpg',
        options: const [
          LineOption(name: 'Size', value: 'Large', priceDelta: '1.00'),
        ],
      ),
    ],
    count: 3,
    warnings: const [],
    subtotalLabel: 'K 15.98',
    deliveryLabel: 'K 2.50',
    discountLabel: 'K 0.00',
    totalLabel: 'K 18.48',
    total: '18.48',
    currencySymbol: 'K',
  );
}

FoodOrder sampleOrder() {
  return const FoodOrder(
    number: 'FL2612098A1C',
    status: 'preparing',
    statusLabel: 'Preparing',
    orderType: 'delivery',
    orderTypeLabel: 'Delivery',
    totalLabel: 'K 18.48',
    paymentLabel: 'Cash on Delivery',
    preferredLabel: 'As soon as possible',
    createdLabel: '09 Dec 2026, 18:40',
    itemQty: 3,
    isFinal: false,
    subtotalLabel: 'K 15.98',
    deliveryLabel: 'K 2.50',
    discountLabel: 'K 0.00',
    addressLine: '18 Ember Lane',
    city: 'Lusaka',
    paymentStatusLabel: 'Pending',
    items: [
      OrderItem(
        name: 'Spicy Chicken Burger',
        quantity: 2,
        lineLabel: 'K 12.98',
        options: [
          LineOption(name: 'Size', value: 'Regular', priceDelta: '0.00'),
        ],
      ),
      OrderItem(
        name: 'Salted Fries',
        quantity: 1,
        lineLabel: 'K 3.00',
        options: [],
      ),
    ],
    steps: [
      StatusStep(
        status: 'pending',
        label: 'Pending',
        state: 'done',
        at: '09 Dec 2026, 18:40',
        note: 'Order placed',
      ),
      StatusStep(
        status: 'confirmed',
        label: 'Confirmed',
        state: 'done',
        at: '09 Dec 2026, 18:44',
      ),
      StatusStep(
        status: 'preparing',
        label: 'Preparing',
        state: 'current',
        at: '09 Dec 2026, 18:51',
      ),
      StatusStep(
        status: 'out_for_delivery',
        label: 'Out for Delivery',
        state: 'upcoming',
      ),
      StatusStep(status: 'delivered', label: 'Delivered', state: 'upcoming'),
    ],
  );
}

CheckoutBundle sampleCheckout() {
  return CheckoutBundle(
    cart: sampleCart(),
    user: const UserAccount(
      id: 2,
      firstName: 'Alex',
      lastName: 'Rivera',
      email: 'alex.rivera@foodielovers.test',
      phone: '+260970000000',
      emailVerified: true,
    ),
    addresses: const [
      Address(
        id: 1,
        label: 'Home',
        recipientName: 'Alex Rivera',
        phone: '+260970000000',
        addressLine: '18 Ember Lane',
        city: 'Lusaka',
        area: 'Flavour District',
        isDefault: true,
      ),
    ],
    slots: const [
      TimeSlot(value: 'ASAP', label: 'As soon as possible'),
      TimeSlot(value: '2026-12-09 19:00', label: 'Today, 7:00 PM'),
    ],
    methods: const [
      PayMethod(key: 'cod', label: 'Cash on Delivery'),
      PayMethod(key: 'manual', label: 'Manual payment'),
    ],
    methodsByType: const {
      'delivery': [
        PayMethod(key: 'cod', label: 'Cash on Delivery'),
        PayMethod(key: 'manual', label: 'Manual payment'),
      ],
      'collection': [
        PayMethod(key: 'coc', label: 'Cash on Collection'),
        PayMethod(key: 'manual', label: 'Manual payment'),
      ],
    },
    business: BusinessInfo.fallback,
    emailVerified: true,
  );
}
