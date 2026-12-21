import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../core/nfc_scanner_card.dart';
import '../../core/receipt_dialog.dart';
import '../auth/pos_session_notifier.dart';
import 'play_controller.dart';

class PlayScreen extends ConsumerStatefulWidget {
  const PlayScreen({super.key});

  @override
  ConsumerState<PlayScreen> createState() => _PlayScreenState();
}

class _PlayScreenState extends ConsumerState<PlayScreen> {
  StreamSubscription<String>? _nfcSub;

  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      ref.read(playControllerProvider.notifier).loadTickets();
      final nfc = ref.read(nfcServiceProvider);
      nfc.startReader();
      _nfcSub = nfc.uidStream.listen((uid) {
        if (mounted) {
          ref.read(playControllerProvider.notifier).lookupUid(uid);
        }
      });
    });
  }

  @override
  void dispose() {
    _nfcSub?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final play = ref.watch(playControllerProvider);
    final controller = ref.read(playControllerProvider.notifier);

    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= 780;

        if (isWide) {
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(flex: 6, child: _buildTicketSection(play, controller)),
                const SizedBox(width: 16),
                Expanded(
                  flex: 5,
                  child: SingleChildScrollView(
                    child: _buildCheckoutSection(context, play, controller),
                  ),
                ),
              ],
            ),
          );
        }

        return SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              _buildTicketSection(play, controller, shrinkWrap: true),
              const SizedBox(height: 16),
              _buildCheckoutSection(context, play, controller),
            ],
          ),
        );
      },
    );
  }

  Widget _buildTicketSection(
    PlayState play,
    PlayController controller, {
    bool shrinkWrap = false,
  }) {
    if (play.isLoadingTickets) {
      return const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()));
    }

    if (play.ticketList.isEmpty) {
      return Card(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const Text('Belum ada paket / tiket aktif.', style: TextStyle(fontWeight: FontWeight.w600)),
              const SizedBox(height: 12),
              OutlinedButton(onPressed: controller.loadTickets, child: const Text('Muat Ulang Paket')),
            ],
          ),
        ),
      );
    }

    final grid = GridView.builder(
      shrinkWrap: shrinkWrap,
      physics: shrinkWrap ? const NeverScrollableScrollPhysics() : null,
      gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
        maxCrossAxisExtent: 260,
        mainAxisSpacing: 12,
        crossAxisSpacing: 12,
        mainAxisExtent: 136,
      ),
      itemCount: play.ticketList.length,
      itemBuilder: (context, index) {
        final t = play.ticketList[index];
        final selected = play.selectedTicket?.id == t.id;
        return InkWell(
          onTap: () => controller.selectTicket(t),
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: selected ? AppTheme.brandNavy : Theme.of(context).colorScheme.surface,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: selected ? AppTheme.brandRed : Theme.of(context).colorScheme.outline,
                width: selected ? 2.5 : 1,
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  '${t.code} · ${t.guestsPerUnit} org',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: selected ? Colors.white70 : Colors.grey,
                  ),
                ),
                Flexible(
                  child: Text(
                    t.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: selected ? Colors.white : null,
                    ),
                  ),
                ),
                Text(
                  PosFormatters.idr(t.effectivePrice),
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: selected ? AppTheme.brandGold : AppTheme.brandTeal,
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );

    if (shrinkWrap) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('1. Pilih Paket / Tiket Masuk', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          grid,
        ],
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text('1. Pilih Paket / Tiket Masuk', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            IconButton(onPressed: controller.loadTickets, icon: const Icon(Icons.refresh), tooltip: 'Refresh paket'),
          ],
        ),
        const SizedBox(height: 8),
        Expanded(child: grid),
      ],
    );
  }

  Widget _buildCheckoutSection(BuildContext context, PlayState play, PlayController controller) {
    final ticket = play.selectedTicket;
    final lookup = play.lookup;
    final total = (ticket?.effectivePrice ?? 0) * play.quantity;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Text('2. Tap Kartu & Konfirmasi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        const SizedBox(height: 10),
        NfcScannerCard(
          title: 'Tap Kartu Member',
          subtitle: '1 tap = 1 orang. Tap lagi untuk tamu berikutnya.',
          isBusy: play.isLookingUp,
          onUidCaptured: controller.lookupUid,
        ),
        const SizedBox(height: 12),
        if (play.errorMessage != null)
          Card(
            color: Theme.of(context).colorScheme.error.withValues(alpha: 0.1),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    play.errorMessage!,
                    style: TextStyle(color: Theme.of(context).colorScheme.error, fontWeight: FontWeight.w600),
                  ),
                  if (play.isTimeoutPending) ...[
                    const SizedBox(height: 10),
                    FilledButton(
                      onPressed: play.isCharging ? null : controller.retryOrRecoverPending,
                      child: const Text('Cek & Ulangi Transaksi Ini'),
                    ),
                  ],
                ],
              ),
            ),
          ),
        if (play.successMessage != null)
          Card(
            color: AppTheme.brandTeal.withValues(alpha: 0.12),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    play.successMessage!,
                    style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.brandTeal),
                  ),
                  if (play.printMessage != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      play.printMessage!,
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ],
                  if (play.lastReceipt != null) ...[
                    const SizedBox(height: 8),
                    OutlinedButton.icon(
                      onPressed: () {
                        showDialog<void>(
                          context: context,
                          builder: (_) => ReceiptDialog(
                            receipt: play.lastReceipt!,
                            printerService: ref.read(printerServiceProvider),
                            printerConfig: ref.read(posSessionProvider).printerConfig,
                          ),
                        );
                      },
                      icon: const Icon(Icons.receipt_long),
                      label: const Text('Lihat / Cetak Struk'),
                    ),
                  ],
                ],
              ),
            ),
          ),
        if (lookup != null) ...[
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(lookup.memberName, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                            Text('${lookup.memberCode} | ${lookup.maskedPhone} | UID ${lookup.cardUid}',
                                style: const TextStyle(fontSize: 12, color: Colors.grey)),
                          ],
                        ),
                      ),
                      IconButton(
                        onPressed: controller.clearSelection,
                        icon: const Icon(Icons.close),
                        tooltip: 'Ganti kartu',
                      ),
                    ],
                  ),
                  const Divider(height: 20),
                  Row(
                    children: [
                      const Expanded(
                        child: Text('Saldo Tersedia', style: TextStyle(fontWeight: FontWeight.w600)),
                      ),
                      const SizedBox(width: 8),
                      Flexible(
                        child: Text(
                          PosFormatters.idr(lookup.walletBalance),
                          textAlign: TextAlign.right,
                          style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: AppTheme.brandTeal),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    alignment: WrapAlignment.spaceBetween,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      const Text('Jumlah Orang / Tap', style: TextStyle(fontWeight: FontWeight.w600)),
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          IconButton.outlined(
                            onPressed: play.quantity > 1 ? () => controller.setQuantity(play.quantity - 1) : null,
                            icon: const Icon(Icons.remove),
                          ),
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 14),
                            child: Text('${play.quantity}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                          ),
                          IconButton.outlined(
                            onPressed: () => controller.setQuantity(play.quantity + 1),
                            icon: const Icon(Icons.add),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  FilledButton(
                    onPressed: (ticket == null || play.isCharging || play.isTimeoutPending)
                        ? null
                        : () => controller.confirmCharge(keepCardForNextTap: true),
                    child: Text(
                      play.isCharging
                          ? 'Memproses Tagihan...'
                          : 'Potong Saldo ${PosFormatters.idr(total)} (${ticket?.name ?? '-'})',
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}
