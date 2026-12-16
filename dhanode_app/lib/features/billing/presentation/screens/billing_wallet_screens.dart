import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';

// ==========================================================
// Set_18 Screen: Credits Wallet & Ledger
// ==========================================================
class CreditsWalletScreen extends StatelessWidget {
  const CreditsWalletScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: SingleChildScrollView(
        child: Column(
          children: [
            // Dark Header
            Container(
              padding: EdgeInsets.only(
                top: MediaQuery.of(context).padding.top + 8,
                left: 16,
                right: 16,
                bottom: 16,
              ),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                ),
              ),
              child: Column(
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new_rounded,
                            color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 26),
                      IconButton(
                        icon: const Icon(Icons.receipt_long_outlined,
                            color: Colors.white),
                        onPressed: () => context.push('/billing/invoices'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: const [
                          Text('Credits & Wallet',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 22,
                                  fontWeight: FontWeight.w900)),
                          Text('AI compute units & usage breakdown',
                              style: TextStyle(
                                  color: Colors.white70, fontSize: 12)),
                        ],
                      ),
                    ],
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // Balance Card
                  Container(
                    padding: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFF0D6EFD), Color(0xFF0A58CA)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(20),
                      boxShadow: [
                        BoxShadow(
                            color: const Color(0xFF0D6EFD).withOpacity(0.3),
                            blurRadius: 16,
                            offset: const Offset(0, 6)),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: const [
                            Text('Available AI Credits',
                                style: TextStyle(
                                    color: Colors.white70,
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600)),
                            Icon(Icons.auto_awesome_rounded,
                                color: Color(0xFFFFC107), size: 24),
                          ],
                        ),
                        const SizedBox(height: 10),
                        const Text('68,040',
                            style: TextStyle(
                                color: Colors.white,
                                fontSize: 36,
                                fontWeight: FontWeight.w900)),
                        const SizedBox(height: 4),
                        const Text('≈ 68,040 WhatsApp AI automated responses',
                            style: TextStyle(
                                color: Colors.white70, fontSize: 11.5)),
                        const SizedBox(height: 16),
                        SizedBox(
                          width: double.infinity,
                          height: 44,
                          child: ElevatedButton(
                            onPressed: () => context.push('/billing/recharge'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: Colors.white,
                              foregroundColor: const Color(0xFF0D6EFD),
                              shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('+ Recharge Credits',
                                style: TextStyle(
                                    fontWeight: FontWeight.bold, fontSize: 14)),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: const [
                      Text('Credit Usage This Month',
                          style: TextStyle(
                              fontSize: 15, fontWeight: FontWeight.w800)),
                      Text('5,420 spent',
                          style: TextStyle(
                              fontSize: 12,
                              color: Color(0xFF64748B),
                              fontWeight: FontWeight.w600)),
                    ],
                  ),
                  const SizedBox(height: 10),

                  _buildUsageRow(Icons.chat_bubble_outline,
                      'WhatsApp AI Autonomous Replies', '4,860 credits', 0.89),
                  const SizedBox(height: 8),
                  _buildUsageRow(Icons.psychology_outlined,
                      'AI Knowledge Base Training', '500 credits', 0.09),
                  const SizedBox(height: 8),
                  _buildUsageRow(Icons.image_outlined, 'AI Marketing Posters',
                      '60 credits', 0.02),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildUsageRow(
      IconData icon, String title, String cost, double factor) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        fontSize: 12.5, fontWeight: FontWeight.bold)),
                const SizedBox(height: 4),
                ClipRRect(
                  borderRadius: BorderRadius.circular(2),
                  child: LinearProgressIndicator(
                      value: factor,
                      minHeight: 4,
                      backgroundColor: const Color(0xFFE2E8F0),
                      valueColor: const AlwaysStoppedAnimation<Color>(
                          Color(0xFF0D6EFD))),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Text(cost,
              style:
                  const TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_18 Screen: Recharge Credits Packs & Checkout
// ==========================================================
class RechargeCreditsScreen extends StatelessWidget {
  const RechargeCreditsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Buy AI Credits',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildCreditPack(context, 'Top-up 500', '500 Credits', '₹500',
              '₹1 = 1 credit'),
          const SizedBox(height: 12),
          _buildCreditPack(context, 'Top-up 1,000 (Popular)', '1,000 Credits',
              '₹1,000', '₹1 = 1 credit',
              isPopular: true),
          const SizedBox(height: 12),
          _buildCreditPack(context, 'Top-up 2,500', '2,500 Credits',
              '₹2,500', '₹1 = 1 credit'),
        ],
      ),
    );
  }

  Widget _buildCreditPack(BuildContext context, String name, String credits,
      String price, String rate,
      {bool isPopular = false}) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
            color:
                isPopular ? const Color(0xFF0D6EFD) : const Color(0xFFE2E8F0),
            width: isPopular ? 2 : 1),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(name,
                  style: const TextStyle(
                      fontSize: 14, fontWeight: FontWeight.w800)),
              Text(credits,
                  style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w900,
                      color: Color(0xFF0D6EFD))),
              Text(rate,
                  style:
                      const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
          ElevatedButton(
            onPressed: () {
              ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
                  content: Text('Payment gateway opened!'),
                  backgroundColor: Color(0xFF10B981)));
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0D6EFD),
              shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10)),
            ),
            child: Text(price,
                style: const TextStyle(
                    color: Colors.white, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_19 Screen: Billing Invoices History
// ==========================================================
class BillingInvoicesScreen extends StatelessWidget {
  const BillingInvoicesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Tax Invoices',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildInvoiceCard(
              'INV-2026-0584', 'May 01, 2026', '₹2,499', 'Paid ✓'),
          const SizedBox(height: 10),
          _buildInvoiceCard(
              'INV-2026-0412', 'Apr 01, 2026', '₹2,499', 'Paid ✓'),
          const SizedBox(height: 10),
          _buildInvoiceCard(
              'INV-2026-0298', 'Mar 01, 2026', '₹999', 'Paid ✓'),
        ],
      ),
    );
  }

  Widget _buildInvoiceCard(
      String invNo, String date, String amount, String status) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(invNo,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.bold)),
              Text(date,
                  style:
                      const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(amount,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w900)),
              Text(status,
                  style: const TextStyle(
                      fontSize: 11,
                      color: Color(0xFF166534),
                      fontWeight: FontWeight.bold)),
            ],
          ),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 089 (Set 20 - Image 3): Choose Subscription Plan Screen
// ==============================================================================
class ChooseSubscriptionPlanScreen extends StatefulWidget {
  const ChooseSubscriptionPlanScreen({super.key});

  @override
  State<ChooseSubscriptionPlanScreen> createState() =>
      _ChooseSubscriptionPlanScreenState();
}

class _ChooseSubscriptionPlanScreenState
    extends State<ChooseSubscriptionPlanScreen> {
  bool _isYearly = false;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Choose Your Plan',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('Page 86',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              // Billing Cycle Switch
              Container(
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                    color: const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(30)),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    InkWell(
                      onTap: () => setState(() => _isYearly = false),
                      child: Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 20, vertical: 8),
                          decoration: BoxDecoration(
                              color: !_isYearly
                                  ? Colors.white
                                  : Colors.transparent,
                              borderRadius: BorderRadius.circular(20)),
                          child: Text('Monthly',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: !_isYearly
                                      ? const Color(0xFF0D6EFD)
                                      : const Color(0xFF64748B)))),
                    ),
                    InkWell(
                      onTap: () => setState(() => _isYearly = true),
                      child: Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 20, vertical: 8),
                          decoration: BoxDecoration(
                              color:
                                  _isYearly ? Colors.white : Colors.transparent,
                              borderRadius: BorderRadius.circular(20)),
                          child: Text('Yearly',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: _isYearly
                                      ? const Color(0xFF0D6EFD)
                                      : const Color(0xFF64748B)))),
                    ),
                    const SizedBox(width: 4),
                    Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                            color: const Color(0xFFDCFCE7),
                            borderRadius: BorderRadius.circular(10)),
                        child: const Text('Save 20%',
                            style: TextStyle(
                                fontSize: 9,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF16A34A)))),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Launch (Monthly Bundle)
              _buildPlanCard(
                  'Launch · लॉन्च',
                  '₹999',
                  '/month',
                  false,
                  [
                    '250 AI credits / month',
                    '3 users (owner included)',
                    '1 WhatsApp number',
                    '1 business, 1 branch',
                    'Team sees assigned leads',
                    'Email support'
                  ],
                  'Current Plan',
                  () {}),
              const SizedBox(height: 16),

              // Grow (Monthly Bundle, most chosen)
              _buildPlanCard(
                  'Grow · ग्रो',
                  '₹2,499',
                  '/month',
                  true,
                  [
                    '1,000 AI credits / month',
                    '10 users (owner included)',
                    '3 WhatsApp numbers',
                    '1 business, 3 branches',
                    'Manager view',
                    'Chat and email support'
                  ],
                  'Choose Grow',
                  () => context.push('/billing/checkout')),
              const SizedBox(height: 16),

              // Scale (Monthly Bundle). Empire is a custom quote from sales.
              _buildPlanCard(
                  'Scale · स्केल',
                  '₹5,999',
                  '/month',
                  false,
                  [
                    '3,125 AI credits / month',
                    '25 users (owner included)',
                    '6 WhatsApp numbers',
                    '3 businesses, 10 branches',
                    'Owner overview',
                    'Priority support'
                  ],
                  'Choose Scale',
                  () => context.push('/billing/checkout')),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPlanCard(
      String name,
      String price,
      String period,
      bool isPopular,
      List<String> features,
      String btnLabel,
      VoidCallback onTap) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
            color:
                isPopular ? const Color(0xFF0D6EFD) : const Color(0xFFE2E8F0),
            width: isPopular ? 2 : 1),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (isPopular)
            Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                    color: const Color(0xFF0D6EFD),
                    borderRadius: BorderRadius.circular(6)),
                child: const Text('★ Most Popular',
                    style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        color: Colors.white))),
          Text(name,
              style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w900,
                  color: Color(0xFF0F172A))),
          const SizedBox(height: 6),
          Row(children: [
            Text(price,
                style: const TextStyle(
                    fontSize: 28,
                    fontWeight: FontWeight.w900,
                    color: Color(0xFF0D6EFD))),
            Text(period,
                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)))
          ]),
          const Divider(height: 24),
          ...features.map((f) => Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(children: [
                const Icon(Icons.check_circle_rounded,
                    color: Color(0xFF0D6EFD), size: 16),
                const SizedBox(width: 8),
                Text(f,
                    style:
                        const TextStyle(fontSize: 11, color: Color(0xFF0F172A)))
              ]))),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: ElevatedButton(
              onPressed: onTap,
              style: ElevatedButton.styleFrom(
                  backgroundColor: isPopular
                      ? const Color(0xFF0D6EFD)
                      : const Color(0xFFEFF6FF),
                  foregroundColor:
                      isPopular ? Colors.white : const Color(0xFF0D6EFD),
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12))),
              child: Text(btnLabel,
                  style: const TextStyle(
                      fontSize: 14, fontWeight: FontWeight.bold)),
            ),
          ),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 090 (Set 20 - Image 4): Upgrade Plan Checkout Screen
// ==============================================================================
class UpgradePlanCheckoutScreen extends StatefulWidget {
  const UpgradePlanCheckoutScreen({super.key});

  @override
  State<UpgradePlanCheckoutScreen> createState() =>
      _UpgradePlanCheckoutScreenState();
}

class _UpgradePlanCheckoutScreenState extends State<UpgradePlanCheckoutScreen> {
  int _selectedPayment = 0; // 0: UPI, 1: Card, 2: NetBanking
  bool _agreed = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Upgrade to Grow',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('87 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Order Summary Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Grow Plan',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹2,499 /month',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    SizedBox(height: 6),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Tax (GST)',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹0',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 20),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Total',
                              style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          Text('₹2,499',
                              style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w900,
                                  color: Color(0xFF0D6EFD)))
                        ]),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Billing Details Form
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Billing Details',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const SizedBox(height: 12),
                    TextField(
                        controller: TextEditingController(
                            text: 'Acme Digital Solutions Pvt. Ltd.'),
                        decoration: const InputDecoration(
                            labelText: 'Business Name *',
                            border: OutlineInputBorder())),
                    const SizedBox(height: 12),
                    TextField(
                        controller: TextEditingController(
                            text: 'billing@acmedigital.in'),
                        decoration: const InputDecoration(
                            labelText: 'Billing Email *',
                            border: OutlineInputBorder())),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Payment Method Selector
              const Text('Payment Method',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                      child: _buildPayOption(
                          0, Icons.account_balance_wallet_outlined, 'UPI')),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildPayOption(
                          1, Icons.credit_card_outlined, 'Card')),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildPayOption(
                          2, Icons.account_balance_outlined, 'Net Banking')),
                ],
              ),
              const SizedBox(height: 24),

              // Pay Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/billing/credit-transactions'),
                  icon: const Icon(Icons.lock_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Pay ₹2,499',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPayOption(int id, IconData icon, String label) {
    final bool isSelected = _selectedPayment == id;

    return InkWell(
      onTap: () => setState(() => _selectedPayment = id),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Column(
          children: [
            Icon(icon,
                color: isSelected
                    ? const Color(0xFF0D6EFD)
                    : const Color(0xFF64748B),
                size: 20),
            const SizedBox(height: 4),
            Text(label,
                style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: isSelected
                        ? const Color(0xFF0D6EFD)
                        : const Color(0xFF64748B))),
          ],
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 091 (Set 20 - Image 5): Credit Transactions History Screen
// ==============================================================================
class CreditTransactionsHistoryScreen extends StatelessWidget {
  const CreditTransactionsHistoryScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Credit Transactions',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('89',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Balance Card
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Current Balance',
                            style: TextStyle(
                                fontSize: 11, color: Color(0xFF64748B))),
                        SizedBox(height: 4),
                        Text('12,460',
                            style: TextStyle(
                                fontSize: 28,
                                fontWeight: FontWeight.w900,
                                color: Color(0xFF0D6EFD))),
                        Text('credits available',
                            style: TextStyle(
                                fontSize: 10, color: Color(0xFF64748B))),
                      ],
                    ),
                    Icon(Icons.auto_awesome,
                        color: Color(0xFF0D6EFD), size: 36),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Activity Feed List
              const Text('24 May 2025',
                  style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF64748B))),
              const SizedBox(height: 6),
              _buildTxItem('Plan renewal', '24 May 2025, 10:30 AM',
                  '+1,000 credits', const Color(0xFF16A34A)),
              const SizedBox(height: 14),

              const Text('23 May 2025',
                  style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF64748B))),
              const SizedBox(height: 6),
              _buildTxItem('WhatsApp AI chat', '23 May 2025, 04:15 PM',
                  '-2 credits', const Color(0xFFDC2626)),
              const SizedBox(height: 6),
              _buildTxItem('Image generation', '23 May 2025, 02:40 PM',
                  '-20 credits', const Color(0xFFDC2626)),
              const SizedBox(height: 6),
              _buildTxItem('AI model training', '23 May 2025, 11:05 AM',
                  '-500 credits', const Color(0xFFDC2626)),
              const SizedBox(height: 6),
              _buildTxItem('Video generation', '23 May 2025, 09:20 AM',
                  '-80 credits', const Color(0xFFDC2626)),
              const SizedBox(height: 20),

              // Statement Button
              SizedBox(
                width: double.infinity,
                height: 48,
                child: OutlinedButton.icon(
                  onPressed: () {},
                  icon: const Icon(Icons.download_rounded,
                      size: 16, color: Color(0xFF0D6EFD)),
                  label: const Text('Download statement',
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                  style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTxItem(
      String title, String time, String amount, Color amountColor) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(
        children: [
          CircleAvatar(
              radius: 14,
              backgroundColor: amountColor.withOpacity(0.1),
              child: Icon(
                  amountColor == const Color(0xFF16A34A)
                      ? Icons.add
                      : Icons.remove,
                  color: amountColor,
                  size: 14)),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0F172A))),
                Text(time,
                    style:
                        const TextStyle(fontSize: 9, color: Color(0xFF64748B))),
              ],
            ),
          ),
          Text(amount,
              style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: amountColor)),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 092 (Set 21 - Image 1): AI Credits Usage Screen
// ==============================================================================
class AiCreditsUsageScreen extends StatelessWidget {
  const AiCreditsUsageScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('AI Credits',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('88 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Hero Credits Card
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                      colors: [Color(0xFF0D6EFD), Color(0xFF0A1B39)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  children: [
                    const Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('CREDITS AVAILABLE',
                                  style: TextStyle(
                                      fontSize: 10,
                                      color: Colors.white70,
                                      fontWeight: FontWeight.bold)),
                              SizedBox(height: 4),
                              Text('12,460',
                                  style: TextStyle(
                                      fontSize: 32,
                                      fontWeight: FontWeight.w900,
                                      color: Colors.white))
                            ]),
                        Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text('CURRENT PLAN: Grow',
                                  style: TextStyle(
                                      fontSize: 10,
                                      color: Colors.white70,
                                      fontWeight: FontWeight.bold)),
                              SizedBox(height: 4),
                              Text('RENEWS ON: 01 Jun 2025',
                                  style: TextStyle(
                                      fontSize: 10, color: Colors.white70))
                            ]),
                      ],
                    ),
                    const SizedBox(height: 16),
                    LinearProgressIndicator(
                        value: 0.62,
                        backgroundColor: Colors.white24,
                        color: const Color(0xFF22C55E),
                        minHeight: 8,
                        borderRadius: BorderRadius.circular(4)),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Category Breakdown Row
              const Text('Usage by Category',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _buildCategoryCard(
                        'AI Chats', '4,280', '34%', Icons.chat_bubble_outline),
                    const SizedBox(width: 8),
                    _buildCategoryCard(
                        'AI Training', '1,500', '12%', Icons.school_outlined),
                    const SizedBox(width: 8),
                    _buildCategoryCard(
                        'Image Gen', '760', '6%', Icons.image_outlined),
                    const SizedBox(width: 8),
                    _buildCategoryCard(
                        'Video Gen', '1,000', '8%', Icons.video_call_outlined),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Action Buttons Row
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () => context.push('/billing/buy-credits'),
                      icon: const Icon(Icons.shopping_cart_outlined,
                          color: Colors.white, size: 16),
                      label: const Text('Buy More Credits',
                          style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.bold,
                              color: Colors.white)),
                      style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0D6EFD),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 14)),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () =>
                          context.push('/billing/credit-transactions'),
                      icon: const Icon(Icons.receipt_long_outlined,
                          size: 16, color: Color(0xFF0D6EFD)),
                      label: const Text('View Transactions',
                          style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0D6EFD))),
                      style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFF0D6EFD)),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 14)),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCategoryCard(
      String label, String credits, String pct, IconData icon) {
    return Container(
      width: 110,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        children: [
          Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
          const SizedBox(height: 6),
          Text(label,
              style: const TextStyle(fontSize: 10, color: Color(0xFF64748B))),
          Text(credits,
              style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF0F172A))),
          Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(4)),
              child: Text(pct,
                  style: const TextStyle(
                      fontSize: 9,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0D6EFD)))),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 093 (Set 21 - Image 2): Buy More Credits Screen
// ==============================================================================
class BuyMoreCreditsScreen extends StatefulWidget {
  const BuyMoreCreditsScreen({super.key});

  @override
  State<BuyMoreCreditsScreen> createState() => _BuyMoreCreditsScreenState();
}

class _BuyMoreCreditsScreenState extends State<BuyMoreCreditsScreen> {
  int _selectedPack = 1; // 1: Value Pack (5,000)

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Buy More Credits',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('90',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Balance Header
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Choose a credit pack',
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0F172A))),
                  Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(20)),
                      child: const Text('Current: 12,460 Credits',
                          style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0D6EFD)))),
                ],
              ),
              const SizedBox(height: 14),

              // 3 Packs Row
              Row(
                children: [
                  Expanded(
                      child: _buildPackTile(0, 'Mini', '500', '₹500', false)),
                  const SizedBox(width: 8),
                  Expanded(
                      child:
                          _buildPackTile(1, 'Value', '1,000', '₹1,000', true)),
                  const SizedBox(width: 8),
                  Expanded(
                      child:
                          _buildPackTile(2, 'Pro', '2,500', '₹2,500', false)),
                ],
              ),
              const SizedBox(height: 20),

              // Order Summary Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Value Pack (5,000 Credits)',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹1,000',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    SizedBox(height: 6),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Tax (GST)',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹0',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 20),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Total Amount',
                              style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          Text('₹1,000',
                              style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w900,
                                  color: Color(0xFF0D6EFD)))
                        ]),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Proceed to Payment Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/billing/complete-payment'),
                  icon: const Icon(Icons.lock_outline_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Proceed to Payment',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPackTile(
      int id, String name, String credits, String price, bool isPopular) {
    final bool isSelected = _selectedPack == id;

    return InkWell(
      onTap: () => setState(() => _selectedPack = id),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0),
              width: isSelected ? 2 : 1),
        ),
        child: Column(
          children: [
            if (isPopular)
              Container(
                  margin: const EdgeInsets.only(bottom: 4),
                  padding:
                      const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                      color: const Color(0xFF0D6EFD),
                      borderRadius: BorderRadius.circular(4)),
                  child: const Text('Popular',
                      style: TextStyle(
                          fontSize: 8,
                          fontWeight: FontWeight.bold,
                          color: Colors.white))),
            Text(name,
                style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A))),
            Text(credits,
                style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w900,
                    color: Color(0xFF0D6EFD))),
            const Text('Credits',
                style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
            const SizedBox(height: 8),
            Text(price,
                style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A))),
          ],
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 094 (Set 21 - Image 3): Complete Payment Screen
// ==============================================================================
class CompletePaymentScreen extends StatelessWidget {
  const CompletePaymentScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Complete Payment',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('91 / 100',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Order Summary Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Value Pack (5,000 Credits)',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹1,000.00',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    SizedBox(height: 6),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Tax (GST)',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹0.00',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 20),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Total Amount',
                              style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          Text('₹1,000.00',
                              style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w900,
                                  color: Color(0xFF0D6EFD)))
                        ]),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // UPI Section Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Pay with UPI',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                            child: TextField(
                                controller: TextEditingController(
                                    text: 'rajesh.patel@okicici'),
                                decoration: const InputDecoration(
                                    hintText: 'Enter UPI ID',
                                    border: OutlineInputBorder()))),
                        const SizedBox(width: 8),
                        ElevatedButton(
                            onPressed: () {},
                            style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF0D6EFD)),
                            child: const Text('Verify',
                                style: TextStyle(color: Colors.white))),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Pay Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/billing/payment-success'),
                  icon: const Icon(Icons.lock_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Pay ₹2,359.00',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 095 (Set 21 - Image 4): Subscription & Billing Screen
// ==============================================================================
class SubscriptionAndBillingScreen extends StatelessWidget {
  const SubscriptionAndBillingScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Subscription & Billing',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('93',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Current Plan Hero Card
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text('Grow Plan',
                            style: TextStyle(
                                fontSize: 18,
                                fontWeight: FontWeight.w900,
                                color: Color(0xFF0F172A))),
                        Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                                color: const Color(0xFFDCFCE7),
                                borderRadius: BorderRadius.circular(10)),
                            child: const Text('Active',
                                style: TextStyle(
                                    fontSize: 9,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF16A34A)))),
                      ],
                    ),
                    const SizedBox(height: 4),
                    const Text('₹2,499 /month',
                        style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0D6EFD))),
                    const SizedBox(height: 4),
                    const Text('Next billing on 01 Jun 2025',
                        style:
                            TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Usage Breakdown
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('AI Credits',
                              style: TextStyle(
                                  fontSize: 12, fontWeight: FontWeight.bold)),
                          const Text('7,760 of 15,000 (52%)',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B)))
                        ]),
                    const SizedBox(height: 4),
                    LinearProgressIndicator(
                        value: 0.52,
                        backgroundColor: const Color(0xFFF1F5F9),
                        color: const Color(0xFF0D6EFD),
                        minHeight: 6,
                        borderRadius: BorderRadius.circular(3)),
                    const SizedBox(height: 12),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Employees',
                              style: TextStyle(
                                  fontSize: 12, fontWeight: FontWeight.bold)),
                          const Text('8 of 10 (80%)',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B)))
                        ]),
                    const SizedBox(height: 4),
                    LinearProgressIndicator(
                        value: 0.80,
                        backgroundColor: const Color(0xFFF1F5F9),
                        color: const Color(0xFFEA580C),
                        minHeight: 6,
                        borderRadius: BorderRadius.circular(3)),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Upgrade Plan Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/billing/choose-plan'),
                  icon: const Icon(Icons.arrow_upward_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Upgrade Plan',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 096 (Set 21 - Image 5): Payment Successful Screen
// ==============================================================================
class PaymentSuccessfulScreen extends StatelessWidget {
  const PaymentSuccessfulScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        automaticallyImplyLeading: false,
        title: const Text('Payment Successful',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('92',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const SizedBox(height: 20),
              const CircleAvatar(
                radius: 54,
                backgroundColor: Color(0xFFDCFCE7),
                child: CircleAvatar(
                  radius: 40,
                  backgroundColor: Color(0xFF22C55E),
                  child:
                      Icon(Icons.check_rounded, color: Colors.white, size: 50),
                ),
              ),
              const SizedBox(height: 24),
              const Text('5,000 credits added!',
                  style: TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w900,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              const Text('Thank you! Your payment was successful.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 28),

              // Transaction Receipt Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Transaction ID',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('DHN2405259831',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 16),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Paid Amount',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('₹1,000',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 16),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Payment Method',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('UPI',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // New Balance Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFBFDBFE))),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('New Balance',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B))),
                          Text('13,460 AI Credits',
                              style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w900,
                                  color: Color(0xFF0D6EFD)))
                        ]),
                    Icon(Icons.auto_awesome,
                        color: Color(0xFF0D6EFD), size: 28),
                  ],
                ),
              ),
              const SizedBox(height: 30),

              // Action Buttons
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/billing/credits-usage'),
                  icon: const Icon(Icons.account_balance_wallet_outlined,
                      color: Colors.white, size: 18),
                  label: const Text('View Credit Balance',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: OutlinedButton.icon(
                  onPressed: () => context.go('/dashboard'),
                  icon: const Icon(Icons.dashboard_outlined,
                      size: 16, color: Color(0xFF0D6EFD)),
                  label: const Text('Back to Dashboard',
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                  style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 097 (Set 22 - Image 1): Invoices List Screen
// ==============================================================================
class InvoicesListScreen extends StatelessWidget {
  const InvoicesListScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Invoices',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('94 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              // Summary Cards Row
              Row(
                children: [
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFE2E8F0))),
                      child: const Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Total Paid',
                                style: TextStyle(
                                    fontSize: 11, color: Color(0xFF64748B))),
                            SizedBox(height: 4),
                            Text('₹6,997',
                                style: TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.w900,
                                    color: Color(0xFF0D6EFD)))
                          ]),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFE2E8F0))),
                      child: const Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Next Invoice',
                                style: TextStyle(
                                    fontSize: 11, color: Color(0xFF64748B))),
                            SizedBox(height: 4),
                            Text('01 Jun',
                                style: TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.w900,
                                    color: Color(0xFF0F172A)))
                          ]),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),

              // Filter & Search Bar
              Row(
                children: [
                  Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 12, vertical: 10),
                      decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFFE2E8F0))),
                      child: const Row(children: [
                        Text('2025',
                            style: TextStyle(
                                fontSize: 12, fontWeight: FontWeight.bold)),
                        Icon(Icons.arrow_drop_down)
                      ])),
                  const SizedBox(width: 8),
                  Expanded(
                      child: TextField(
                          decoration: InputDecoration(
                              hintText: 'Search invoices...',
                              prefixIcon: const Icon(Icons.search_rounded),
                              filled: true,
                              fillColor: Colors.white,
                              border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(12))))),
                ],
              ),
              const SizedBox(height: 16),

              // Invoice List
              _buildInvItem('INV-2025-0524', 'Value Credit Pack', '24 May 2025',
                  '₹1,000'),
              const SizedBox(height: 10),
              _buildInvItem(
                  'INV-2025-0501', 'Grow Plan', '01 May 2025', '₹2,499'),
              const SizedBox(height: 10),
              _buildInvItem(
                  'INV-2025-0401', 'Grow Plan', '01 Apr 2025', '₹2,499'),
              const SizedBox(height: 10),
              _buildInvItem(
                  'INV-2025-0301', 'Launch Plan', '01 Mar 2025', '₹999'),
              const SizedBox(height: 24),

              // Download All Button
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: () {},
                  icon: const Icon(Icons.download_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Download All',
                      style:
                          TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildInvItem(String invNo, String plan, String date, String amount) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(
        children: [
          Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(10)),
              child: const Icon(Icons.description_outlined,
                  color: Color(0xFF0D6EFD), size: 20)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(invNo,
                    style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0F172A))),
                Text('$plan • $date',
                    style: const TextStyle(
                        fontSize: 10, color: Color(0xFF64748B))),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(amount,
                  style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w900,
                      color: Color(0xFF0F172A))),
              Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                      color: const Color(0xFFDCFCE7),
                      borderRadius: BorderRadius.circular(4)),
                  child: const Text('Paid',
                      style: TextStyle(
                          fontSize: 8,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF16A34A)))),
            ],
          ),
          const SizedBox(width: 8),
          IconButton(
              icon: const Icon(Icons.download_rounded,
                  color: Color(0xFF0D6EFD), size: 20),
              onPressed: () {}),
        ],
      ),
    );
  }
}
