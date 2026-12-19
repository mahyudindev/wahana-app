import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../auth/pos_session_notifier.dart';

class MembersScreen extends ConsumerStatefulWidget {
  const MembersScreen({super.key});

  @override
  ConsumerState<MembersScreen> createState() => _MembersScreenState();
}

class _MembersScreenState extends ConsumerState<MembersScreen> {
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _uidCtrl = TextEditingController();
  final _searchCtrl = TextEditingController();
  final _replaceUidCtrl = TextEditingController();

  List<Map<String, dynamic>> _members = [];
  bool _busy = false;
  String? _feedback;
  bool _isError = false;
  String _paymentMethod = 'cash';

  @override
  void initState() {
    super.initState();
    Future.microtask(() => _search(''));
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _uidCtrl.dispose();
    _searchCtrl.dispose();
    _replaceUidCtrl.dispose();
    super.dispose();
  }

  Future<void> _search(String q) async {
    setState(() => _busy = true);
    try {
      final list = await ref.read(posRepositoryProvider).searchMembers(q);
      if (!mounted) return;
      setState(() {
        _busy = false;
        _members = list;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _isError = true;
        _feedback = e.message;
      });
    }
  }

  Future<void> _registerMember() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _feedback = null;
      _isError = false;
    });
    try {
      final res = await ref.read(posRepositoryProvider).registerMember(
            fullName: _nameCtrl.text,
            phoneNumber: _phoneCtrl.text,
            cardUid: _uidCtrl.text,
            paymentMethod: _paymentMethod,
            idempotencyKey: PosFormatters.newIdempotencyKey(),
          );
      await ref.read(posSessionProvider.notifier).refreshShift();
      _nameCtrl.clear();
      _phoneCtrl.clear();
      _uidCtrl.clear();
      await _search('');
      if (!mounted) return;
      final m = res['member'] as Map<String, dynamic>;
      setState(() {
        _busy = false;
        _isError = false;
        _feedback = 'Member ${m['full_name']} (${m['member_code']}) berhasil didaftarkan!';
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _isError = true;
        _feedback = e.message;
      });
    }
  }

  Future<void> _showReplaceDialog(Map<String, dynamic> member) async {
    final activeCard = member['active_card'] as Map<String, dynamic>?;
    if (activeCard == null) {
      setState(() {
        _isError = true;
        _feedback = 'Member tidak memiliki kartu aktif untuk diganti.';
      });
      return;
    }

    _replaceUidCtrl.clear();
    final replacementFee = ref.read(posSessionProvider).settings?.cardReplacementFee ?? 0;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Ganti Kartu Hilang: ${member['full_name']}'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Kartu lama (${activeCard['uid']}) akan diblokir permanen dan saldo tetap utuh. '
              'Biaya kartu pengganti: ${replacementFee == 0 ? 'Gratis (Rp 0)' : PosFormatters.idr(replacementFee)}.',
              style: const TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _replaceUidCtrl,
              textCapitalization: TextCapitalization.characters,
              decoration: const InputDecoration(labelText: 'UID Kartu Baru (Hex)'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Ganti Kartu')),
        ],
      ),
    );

    if (confirmed != true || _replaceUidCtrl.text.trim().length < 4) return;

    setState(() => _busy = true);
    try {
      final res = await ref.read(posRepositoryProvider).replaceLostCard(
            oldCardId: activeCard['id'] as String,
            newUid: _replaceUidCtrl.text,
            reason: 'Penggantian kartu hilang melalui POS',
            paymentMethod: 'cash',
            idempotencyKey: PosFormatters.newIdempotencyKey(),
          );
      await _search(_searchCtrl.text);
      if (!mounted) return;
      final wallet = res['wallet'] as Map<String, dynamic>;
      setState(() {
        _busy = false;
        _isError = false;
        _feedback = 'Kartu diganti! Saldo tetap utuh: ${PosFormatters.idr(wallet['balance'])}';
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _isError = true;
        _feedback = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final issuanceFee = ref.watch(posSessionProvider).settings?.cardIssuanceFee ?? 0;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1080),
          child: LayoutBuilder(
            builder: (context, constraints) {
              final isWide = constraints.maxWidth >= 760;

              final registerCard = Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('Daftar Member & Kartu Baru', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 4),
                      Text(
                        'Tarif kartu baru: ${issuanceFee == 0 ? 'Gratis (Rp 0)' : PosFormatters.idr(issuanceFee)}',
                        style: const TextStyle(fontSize: 13, color: AppTheme.brandTeal, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _nameCtrl,
                        decoration: const InputDecoration(labelText: 'Nama Lengkap Member (Wajib)'),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: _phoneCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: const InputDecoration(labelText: 'Nomor HP (Wajib)'),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: _uidCtrl,
                        textCapitalization: TextCapitalization.characters,
                        decoration: const InputDecoration(labelText: 'UID Kartu NFC Baru (Hex)'),
                      ),
                      if (issuanceFee > 0) ...[
                        const SizedBox(height: 10),
                        DropdownButtonFormField<String>(
                          initialValue: _paymentMethod,
                          isExpanded: true,
                          decoration: const InputDecoration(labelText: 'Metode Pembayaran Biaya Kartu'),
                          items: const [
                            DropdownMenuItem(value: 'cash', child: Text('Tunai')),
                            DropdownMenuItem(value: 'noncash', child: Text('Non-Tunai')),
                          ],
                          onChanged: (v) => setState(() => _paymentMethod = v ?? 'cash'),
                        ),
                      ],
                      if (_feedback != null) ...[
                        const SizedBox(height: 10),
                        Text(
                          _feedback!,
                          style: TextStyle(
                            color: _isError ? Theme.of(context).colorScheme.error : AppTheme.brandTeal,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                      const SizedBox(height: 14),
                      FilledButton(
                        onPressed: _busy ? null : _registerMember,
                        child: Text(_busy ? 'Menyimpan...' : 'Simpan & Terbitkan Kartu'),
                      ),
                    ],
                  ),
                ),
              );

              final searchCard = Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('Cari Member & Ganti Kartu Hilang', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _searchCtrl,
                              decoration: const InputDecoration(
                                labelText: 'Nama / No. HP / Kode Member',
                              ),
                              onSubmitted: _search,
                            ),
                          ),
                          const SizedBox(width: 8),
                          OutlinedButton(
                            onPressed: _busy ? null : () => _search(_searchCtrl.text),
                            child: const Text('Cari'),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      if (_members.isEmpty)
                        const Padding(
                          padding: EdgeInsets.all(20),
                          child: Text('Belum ada member yang cocok.', textAlign: TextAlign.center),
                        )
                      else
                        ListView.separated(
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          itemCount: _members.length,
                          separatorBuilder: (_, _) => const Divider(height: 12),
                          itemBuilder: (_, idx) {
                            final m = _members[idx];
                            final wallet = m['wallet'] as Map<String, dynamic>?;
                            final activeCard = m['active_card'] as Map<String, dynamic>?;
                            return Padding(
                              padding: const EdgeInsets.symmetric(vertical: 6),
                              child: Wrap(
                                alignment: WrapAlignment.spaceBetween,
                                crossAxisAlignment: WrapCrossAlignment.center,
                                spacing: 12,
                                runSpacing: 8,
                                children: [
                                  ConstrainedBox(
                                    constraints: const BoxConstraints(minWidth: 200, maxWidth: 340),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text('${m['full_name']} (${m['member_code']})', style: const TextStyle(fontWeight: FontWeight.w700)),
                                        const SizedBox(height: 2),
                                        Text(
                                          'HP: ${m['phone_number']} | UID: ${activeCard?['uid'] ?? '-'}\nSaldo: ${PosFormatters.idr(wallet?['balance'] ?? 0)}',
                                          style: Theme.of(context).textTheme.bodySmall,
                                        ),
                                      ],
                                    ),
                                  ),
                                  OutlinedButton(
                                    onPressed: () => _showReplaceDialog(m),
                                    child: const Text('Ganti Kartu'),
                                  ),
                                ],
                              ),
                            );
                          },
                        ),
                    ],
                  ),
                ),
              );

              if (isWide) {
                return Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(flex: 4, child: registerCard),
                    const SizedBox(width: 16),
                    Expanded(flex: 5, child: searchCard),
                  ],
                );
              }

              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  registerCard,
                  const SizedBox(height: 16),
                  searchCard,
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}
