/**
 * Pemetaan tone badge untuk status klien (satu-satunya lifecycle pipeline).
 */
export const companyStatusTone = {
    baru: 'secondary',
    follow_up: 'warning',
    proposal: 'olive',
    aktif: 'default',
    retensi: 'outline',
};

/**
 * Pemetaan tone badge untuk hasil akhir proyek.
 */
export const projectOutcomeTone = {
    deal: 'success',
    lost: 'danger',
    batal: 'warning',
};

/**
 * Pemetaan tone badge untuk status proposal.
 */
export const proposalStatusTone = {
    draft: 'secondary',
    sent: 'warning',
    approved: 'default',
    rejected: 'danger',
    revision: 'outline',
};

export const contractStatusTone = {
    draft: 'secondary',
    pending: 'warning',
    aktif: 'default',
    selesai: 'success',
};

export const paymentVerificationTone = {
    pending: 'warning',
    terverifikasi: 'success',
    ditolak: 'danger',
};

export const milestoneWorkTone = {
    belum_mulai: 'secondary',
    dikerjakan: 'warning',
    selesai: 'success',
};

export const milestonePaymentTone = {
    pending: 'warning',
    ditagih: 'info',
    lunas: 'success',
};

export const featurePriorityTone = {
    mvp: 'default',
    tinggi: 'warning',
    sedang: 'info',
    rendah: 'secondary',
};

export const featureStatusTone = {
    pending: 'secondary',
    pengerjaan: 'warning',
    selesai: 'success',
    revisi: 'danger',
};

export const invoiceStatusTone = {
    draft: 'secondary',
    terkirim: 'warning',
    jatuh_tempo: 'danger',
    lunas: 'default',
};

export const retentionStatusTone = {
    selesai: 'success',
    tindak_lanjut: 'warning',
};
