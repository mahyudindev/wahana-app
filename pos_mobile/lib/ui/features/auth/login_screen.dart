import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/theme/app_theme.dart';
import 'pairing_dialog.dart';
import 'pos_session_notifier.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _urlController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _urlController.text = ref.read(posSessionProvider).baseUrl;
  }

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    _urlController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    await ref.read(posSessionProvider.notifier).updateBaseUrl(_urlController.text);
    await ref.read(posSessionProvider.notifier).login(
          email: _emailController.text,
          password: _passwordController.text,
        );
  }

  Future<void> _openPairing() async {
    await ref.read(posSessionProvider.notifier).updateBaseUrl(_urlController.text);
    if (!mounted) return;
    await showDialog<bool>(
      context: context,
      builder: (_) => const PairingDialog(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(posSessionProvider);

    return Scaffold(
      backgroundColor: AppTheme.brandNavy,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: Image.asset(
                        'assets/images/playground-logo.jpg',
                        width: 92,
                        height: 92,
                        fit: BoxFit.cover,
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  const Text(
                    'Playground POS Terminal',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    session.isDevicePaired
                        ? 'Terminal Terhubung: ${session.deviceCode ?? session.deviceId}'
                        : 'Terminal belum dipairing (wajib untuk transaksi tiket masuk)',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.white70, fontSize: 13),
                  ),
                  const SizedBox(height: 20),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TextField(
                            controller: _urlController,
                            keyboardType: TextInputType.url,
                            decoration: const InputDecoration(
                              labelText: 'Alamat Server Backend',
                              hintText: 'https://pos.playground.id',
                            ),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _emailController,
                            keyboardType: TextInputType.emailAddress,
                            decoration: const InputDecoration(
                              labelText: 'Email Kasir / Operator',
                              hintText: 'operator@playground.id',
                            ),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _passwordController,
                            obscureText: true,
                            decoration: const InputDecoration(
                              labelText: 'Kata Sandi',
                            ),
                            onSubmitted: (_) => _submit(),
                          ),
                          if (session.errorMessage != null) ...[
                            const SizedBox(height: 12),
                            Text(
                              session.errorMessage!,
                              style: TextStyle(
                                color: Theme.of(context).colorScheme.error,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                          const SizedBox(height: 16),
                          FilledButton(
                            onPressed: session.isLoading ? null : _submit,
                            child: Text(session.isLoading ? 'Memverifikasi...' : 'Masuk POS'),
                          ),
                          const SizedBox(height: 10),
                          OutlinedButton.icon(
                            onPressed: session.isLoading ? null : _openPairing,
                            icon: const Icon(Icons.qr_code_2),
                            label: Text(session.isDevicePaired ? 'Pairing Ulang Terminal' : 'Pairing Terminal Baru'),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
