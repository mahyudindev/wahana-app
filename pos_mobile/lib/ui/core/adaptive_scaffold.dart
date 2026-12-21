import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../core/theme/app_theme.dart';
import '../features/auth/pos_session_notifier.dart';

class PosNavDestination {
  const PosNavDestination({
    required this.label,
    required this.icon,
    required this.route,
  });

  final String label;
  final IconData icon;
  final String route;
}

class AdaptiveScaffold extends ConsumerWidget {
  const AdaptiveScaffold({
    super.key,
    required this.navigationShell,
  });

  final StatefulNavigationShell navigationShell;

  static const double desktopBreakpoint = 720.0;

  static const destinations = [
    PosNavDestination(label: 'Tiket Masuk', icon: Icons.confirmation_number, route: '/play'),
    PosNavDestination(label: 'Top-Up', icon: Icons.account_balance_wallet, route: '/topup'),
    PosNavDestination(label: 'Member', icon: Icons.badge, route: '/members'),
    PosNavDestination(label: 'Shift', icon: Icons.point_of_sale, route: '/shift'),
    PosNavDestination(label: 'Pengaturan', icon: Icons.settings, route: '/status'),
  ];

  void _onSelect(int index) {
    navigationShell.goBranch(
      index,
      initialLocation: index == navigationShell.currentIndex,
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final session = ref.watch(posSessionProvider);
    final shift = session.activeShift;

    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= desktopBreakpoint;
        final isVeryWide = constraints.maxWidth >= 1080;

        return Scaffold(
          appBar: AppBar(
            title: Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: Image.asset(
                    'assets/images/playground-logo.jpg',
                    width: 34,
                    height: 34,
                    fit: BoxFit.cover,
                  ),
                ),
                const SizedBox(width: 10),
                Flexible(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        session.settings?.playgroundName ?? 'Playground POS',
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        '${session.user?.name ?? ''} (${session.user?.roleLabel ?? ''})',
                        style: const TextStyle(fontSize: 11, color: Colors.white70),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
              ],
            ),
            actions: [
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 6),
                child: Chip(
                  backgroundColor: shift != null ? AppTheme.brandTeal : Colors.amber.shade800,
                  side: BorderSide.none,
                  label: Text(
                    shift != null ? 'Shift Aktif' : 'Shift Tutup',
                    style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w600),
                  ),
                ),
              ),
              IconButton(
                tooltip: session.isDarkTheme ? 'Mode Terang' : 'Mode Gelap',
                onPressed: () => ref.read(posSessionProvider.notifier).toggleTheme(),
                icon: Icon(session.isDarkTheme ? Icons.light_mode : Icons.dark_mode),
              ),
              IconButton(
                tooltip: 'Keluar',
                onPressed: () => ref.read(posSessionProvider.notifier).logout(),
                icon: const Icon(Icons.logout),
              ),
            ],
          ),
          body: isWide
              ? Row(
                  children: [
                    NavigationRail(
                      extended: isVeryWide,
                      selectedIndex: navigationShell.currentIndex,
                      onDestinationSelected: _onSelect,
                      backgroundColor: Theme.of(context).colorScheme.surface,
                      destinations: [
                        for (final d in destinations)
                          NavigationRailDestination(
                            icon: Icon(d.icon),
                            label: Text(d.label),
                          ),
                      ],
                    ),
                    const VerticalDivider(width: 1),
                    Expanded(child: navigationShell),
                  ],
                )
              : navigationShell,
          bottomNavigationBar: isWide
              ? null
              : NavigationBar(
                  selectedIndex: navigationShell.currentIndex,
                  onDestinationSelected: _onSelect,
                  destinations: [
                    for (final d in destinations)
                      NavigationDestination(
                        icon: Icon(d.icon),
                        label: d.label,
                      ),
                  ],
                ),
        );
      },
    );
  }
}
