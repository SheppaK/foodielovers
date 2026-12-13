import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';
import 'auth_screen.dart';

class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key});

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  bool _busy = false;

  Future<void> _resend() async {
    setState(() => _busy = true);
    final message = await context.read<AuthController>().resendVerification();
    if (!mounted) return;
    setState(() => _busy = false);
    final url = context.read<AuthController>().verifyUrl;
    if (url != null) {
      final token = Uri.tryParse(url)?.queryParameters['token'];
      if (token != null && token.isNotEmpty) {
        final verified = await context.read<AuthController>().verifyEmail(
          token,
        );
        if (!mounted) return;
        showFoodieMessage(
          context,
          verified ?? 'Email verified. You can place orders.',
        );
        return;
      }
    }
    showFoodieMessage(context, message ?? 'Verification email sent.');
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthController>();
    final user = auth.user;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      children: [
        const Wordmark(),
        const SizedBox(height: 18),
        Text(
          user == null ? 'Account' : 'Hi, ${user.firstName}',
          style: const TextStyle(
            fontSize: 32,
            fontWeight: FontWeight.w800,
            letterSpacing: -0.8,
          ),
        ),
        const SizedBox(height: 12),
        if (!auth.isLoggedIn)
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Sign in to order, keep your cart, and track status.',
                  style: TextStyle(color: BrandColors.muted, height: 1.4),
                ),
                const SizedBox(height: 12),
                PrimaryButton(
                  label: 'Sign in',
                  onPressed: () => Navigator.of(
                    context,
                  ).push(MaterialPageRoute(builder: (_) => const AuthScreen())),
                ),
                const SizedBox(height: 8),
                GhostButton(
                  label: 'Create account',
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) => const AuthScreen(startOnRegister: true),
                    ),
                  ),
                ),
              ],
            ),
          )
        else
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  user?.name ?? 'Signed in',
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (user != null)
                  Text(
                    user.email,
                    style: const TextStyle(color: BrandColors.muted),
                  ),
                if (user != null && user.phone.isNotEmpty)
                  Text(
                    user.phone,
                    style: const TextStyle(color: BrandColors.muted),
                  ),
                if (auth.offline)
                  const Padding(
                    padding: EdgeInsets.only(top: 8),
                    child: Text(
                      'Saved sign-in is on this phone. The server could not be reached just now.',
                      style: TextStyle(color: BrandColors.muted),
                    ),
                  ),
                if (user != null && !user.emailVerified) ...[
                  const SizedBox(height: 10),
                  const Text(
                    'Verify your email before placing an order.',
                    style: TextStyle(color: BrandColors.orange),
                  ),
                  const SizedBox(height: 8),
                  PrimaryButton(
                    label: 'Resend and verify',
                    onPressed: _resend,
                    busy: _busy,
                  ),
                  if (auth.verifyUrl != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text(
                        auth.verifyUrl!,
                        style: const TextStyle(
                          color: BrandColors.muted,
                          fontSize: 12,
                        ),
                      ),
                    ),
                ],
                const SizedBox(height: 12),
                GhostButton(
                  label: 'Log out',
                  onPressed: () => context.read<AuthController>().logout(),
                ),
              ],
            ),
          ),
      ],
    );
  }
}
