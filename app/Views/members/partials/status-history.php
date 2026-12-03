<div class="card content-card mt-4">
    <div class="card-header bg-white border-0 p-4 pb-2">
        <h6 class="fw-bold mb-1">
            <i class="bi bi-clock-history me-2 text-primary"></i>
            Riwayat Perubahan Status
        </h6>
        <p class="text-secondary small mb-0">
            Catatan perubahan status keanggotaan.
        </p>
    </div>

    <div class="card-body p-4">
        <?php if (!empty($statusHistories)) : ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Status Sebelumnya</th>
                            <th>Status Baru</th>
                            <th>Petugas</th>
                            <th>Waktu Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($statusHistories as $history) : ?>
                            <tr>
                                <td><?= esc(ucfirst((string) $history['old_status'])) ?></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary">
                                        <?= esc(ucfirst((string) $history['new_status'])) ?>
                                    </span>
                                </td>
                                <td><?= esc((string) ($history['changed_by'] ?? '-')) ?></td>
                                <td>
                                    <?= !empty($history['changed_at'])
                                        ? esc(date('d/m/Y H:i', strtotime($history['changed_at'])))
                                        : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="text-center py-4">
                <i class="bi bi-clock-history fs-2 text-secondary"></i>
                <p class="text-secondary mt-2 mb-0">
                    Belum ada perubahan status anggota.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>