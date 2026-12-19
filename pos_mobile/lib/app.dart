import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'core/theme/app_theme.dart';
import 'ui/core/adaptive_scaffold.dart';
import 'ui/features/auth/login_screen.dart';
import 'ui/features/auth/pos_session_notifier.dart';
import 'ui/features/cashier/members_screen.dart';
import 'ui/features/cashier/topup_screen.dart';
import 'ui/features/play/play_screen.dart';
import 'ui/features/shift/shift_screen.dart';
import 'ui/features/status/device_status_screen.dart';

class PlaygroundPosApp extends ConsumerStatefulWidget {
  const PlaygroundPosApp({super.key});

  @override
  ConsumerState<PlaygroundPosApp> createState() => _PlaygroundPosAppState();
}

class _PlaygroundPosAppState extends ConsumerState<PlaygroundPosApp> {
  late final GoRouter _router;
  final _authListenable = ValueNotifier<int>(0);

  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(posSessionProvider.notifier).restoreSession());

    _router = GoRouter(
      initialLocation: '/play',
      refreshListenable: _authListenable,
      redirect: (context, state) {
        final session = ref.read(posSessionProvider);
        final onLogin = state.matchedLocation == '/login';
        if (!session.isAuthenticated && !onLogin) return '/login';
        if (session.isAuthenticated && onLogin) return '/play';
        return null;
      },
      routes: [
        GoRoute(
          path: '/login',
          builder: (_, _) => const LoginScreen(),
        ),
        StatefulShellRoute.indexedStack(
          builder: (context, state, shell) => AdaptiveScaffold(navigationShell: shell),
          branches: [
            StatefulShellBranch(routes: [
              GoRoute(path: '/play', builder: (_, _) => const PlayScreen()),
            ]),
            StatefulShellBranch(routes: [
              GoRoute(path: '/topup', builder: (_, _) => const TopupScreen()),
            ]),
            StatefulShellBranch(routes: [
              GoRoute(path: '/members', builder: (_, _) => const MembersScreen()),
            ]),
            StatefulShellBranch(routes: [
              GoRoute(path: '/shift', builder: (_, _) => const ShiftScreen()),
            ]),
            StatefulShellBranch(routes: [
              GoRoute(path: '/status', builder: (_, _) => const DeviceStatusScreen()),
            ]),
          ],
        ),
      ],
    );
  }

  @override
  void dispose() {
    _authListenable.dispose();
    _router.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(posSessionProvider);

    ref.listen(posSessionProvider, (prev, next) {
      if (prev?.isAuthenticated != next.isAuthenticated) {
        _authListenable.value++;
      }
    });

    return MaterialApp.router(
      title: 'Playground POS',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      themeMode: session.isDarkTheme ? ThemeMode.dark : ThemeMode.light,
      routerConfig: _router,
    );
  }
}
