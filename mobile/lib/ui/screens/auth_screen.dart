import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/brand.dart';
import '../../core/validators.dart';
import '../../state/controllers.dart';
import '../widgets/common.dart';

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key, this.startOnRegister = false});

  final bool startOnRegister;

  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _loginForm = GlobalKey<FormState>();
  final _registerForm = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _regEmail = TextEditingController();
  final _phone = TextEditingController();
  final _regPassword = TextEditingController();
  final _confirm = TextEditingController();
  bool _register = false;
  bool _busy = false;
  bool _obscure = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _register = widget.startOnRegister;
  }

  @override
  void dispose() {
    for (final controller in [
      _email,
      _password,
      _first,
      _last,
      _regEmail,
      _phone,
      _regPassword,
      _confirm,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    final form = _register ? _registerForm : _loginForm;
    if (!form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    final auth = context.read<AuthController>();
    final message = _register
        ? await auth.register(
            firstName: _first.text.trim(),
            lastName: _last.text.trim(),
            email: _regEmail.text.trim(),
            phone: _phone.text.trim(),
            password: _regPassword.text,
            passwordConfirmation: _confirm.text,
          )
        : await auth.login(_email.text.trim(), _password.text);
    if (!mounted) return;
    setState(() => _busy = false);
    if (message != null) {
      setState(() => _error = message);
      return;
    }
    Navigator.of(context).pop(true);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
        children: [
          const Center(child: Wordmark()),
          const SizedBox(height: 18),
          Text(
            _register ? 'Create account' : 'Sign in',
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.8,
            ),
          ),
          const SizedBox(height: 6),
          const Text(
            'Good Food, Good Mood',
            textAlign: TextAlign.center,
            style: TextStyle(color: BrandColors.muted),
          ),
          const SizedBox(height: 18),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SegmentedButton<bool>(
                  segments: const [
                    ButtonSegment(value: false, label: Text('Sign in')),
                    ButtonSegment(value: true, label: Text('Register')),
                  ],
                  selected: {_register},
                  onSelectionChanged: (value) => setState(() {
                    _register = value.first;
                    _error = null;
                  }),
                ),
                const SizedBox(height: 16),
                if (_error != null) ...[
                  Text(
                    _error!,
                    style: const TextStyle(color: Color(0xFFFFB4AC)),
                  ),
                  const SizedBox(height: 10),
                ],
                if (_register)
                  Form(
                    key: _registerForm,
                    child: Column(
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: TextFormField(
                                controller: _first,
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
                                controller: _last,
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
                          controller: _regEmail,
                          decoration: const InputDecoration(labelText: 'Email'),
                          keyboardType: TextInputType.emailAddress,
                          validator: FieldValidators.email,
                        ),
                        const SizedBox(height: 10),
                        TextFormField(
                          controller: _phone,
                          decoration: const InputDecoration(labelText: 'Phone'),
                          keyboardType: TextInputType.phone,
                          validator: FieldValidators.phone,
                        ),
                        const SizedBox(height: 10),
                        TextFormField(
                          controller: _regPassword,
                          obscureText: _obscure,
                          decoration: const InputDecoration(
                            labelText: 'Password',
                          ),
                          validator: FieldValidators.password,
                        ),
                        const SizedBox(height: 10),
                        TextFormField(
                          controller: _confirm,
                          obscureText: _obscure,
                          decoration: const InputDecoration(
                            labelText: 'Confirm password',
                          ),
                          validator: (value) => FieldValidators.confirmPassword(
                            value,
                            _regPassword.text,
                          ),
                        ),
                      ],
                    ),
                  )
                else
                  Form(
                    key: _loginForm,
                    child: Column(
                      children: [
                        TextFormField(
                          controller: _email,
                          decoration: const InputDecoration(labelText: 'Email'),
                          keyboardType: TextInputType.emailAddress,
                          validator: FieldValidators.email,
                        ),
                        const SizedBox(height: 10),
                        TextFormField(
                          controller: _password,
                          obscureText: _obscure,
                          decoration: InputDecoration(
                            labelText: 'Password',
                            suffixIcon: IconButton(
                              onPressed: () =>
                                  setState(() => _obscure = !_obscure),
                              icon: Icon(
                                _obscure
                                    ? Icons.visibility_outlined
                                    : Icons.visibility_off_outlined,
                              ),
                            ),
                          ),
                          validator: (value) =>
                              (value == null || value.length < 8)
                              ? 'Password must be at least 8 characters.'
                              : null,
                        ),
                      ],
                    ),
                  ),
                const SizedBox(height: 8),
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton(
                    onPressed: () => setState(() => _obscure = !_obscure),
                    child: Text(_obscure ? 'Show password' : 'Hide password'),
                  ),
                ),
                PrimaryButton(
                  label: _register ? 'Create account' : 'Sign in',
                  onPressed: _submit,
                  busy: _busy,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
