<?php

return [
    'company_status' => [
        'baru' => 'New',
        'follow_up' => 'Follow Up',
        'proposal' => 'Proposal',
        'aktif' => 'Active',
        'retensi' => 'Retention',
    ],
    'company_status_trigger' => [
        'initial_create' => 'Initial creation',
        'project_created' => 'Project created',
        'proposal_sent' => 'Proposal sent',
        'manual' => 'Manual',
        'payment_verified' => 'Payment verified',
        'contract_completed' => 'Contract completed',
    ],
    'project_outcome' => [
        'deal' => 'Deal',
        'lost' => 'Lost',
        'batal' => 'Cancelled',
    ],
    'service_type' => [
        'website' => 'Website Development',
        'mobile_apps' => 'Mobile Apps',
        'landing_page' => 'Landing Page',
        'dashboard' => 'Dashboard',
        'other' => 'Other',
    ],
    'follow_up_trigger_mode' => [
        'inbound' => 'Inbound',
        'outbound' => 'Outbound',
    ],
    'follow_up_topic' => [
        'negosiasi' => 'Negotiation',
        'perbaikan' => 'Fix / Revision',
        'penambahan' => 'Addition',
        'revisi_proyek' => 'Project Revision',
        'proposal' => 'Proposal',
    ],
    'follow_up_status' => [
        'pending' => 'Pending',
        'done' => 'Done',
        'fail' => 'Fail',
    ],
    'proposal_status' => [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'revision' => 'Revision',
    ],
    'contract_status' => [
        'draft' => 'Draft',
        'pending' => 'Pending',
        'aktif' => 'Active',
        'selesai' => 'Completed',
    ],
    'payment_type' => [
        'dp' => 'Down Payment',
        'termin' => 'Termin',
        'pelunasan' => 'Final Payment',
    ],
    'payment_verification_status' => [
        'pending' => 'Pending',
        'terverifikasi' => 'Verified',
        'ditolak' => 'Rejected',
    ],
    'milestone_work_status' => [
        'belum_mulai' => 'Not Started',
        'dikerjakan' => 'In Progress',
        'selesai' => 'Completed',
    ],
    'milestone_payment_status' => [
        'pending' => 'Pending',
        'ditagih' => 'Invoiced',
        'lunas' => 'Paid',
    ],
    'complexity_level' => [
        'ringan' => 'Light',
        'sedang' => 'Medium',
        'kompleks' => 'Complex',
        'sangat_kompleks' => 'Very Complex',
    ],
    'feature_priority' => [
        'mvp' => 'MVP',
        'tinggi' => 'High',
        'sedang' => 'Medium',
        'rendah' => 'Low',
    ],
    'feature_change_origin' => [
        'awal' => 'Initial',
        'penambahan' => 'Addition',
        'revisi' => 'Revision',
    ],
    'feature_status' => [
        'pending' => 'Pending',
        'pengerjaan' => 'In Progress',
        'selesai' => 'Done',
        'revisi' => 'Revision',
    ],
    'invoice_status' => [
        'draft' => 'Draft',
        'terkirim' => 'Sent',
        'jatuh_tempo' => 'Overdue',
        'lunas' => 'Paid',
    ],
    'retention_activity_type' => [
        'maintenance' => 'Maintenance',
        'check_in' => 'Check-in',
        'bug_fix' => 'Bug Fix',
        'monitoring' => 'Monitoring',
        'other' => 'Other',
    ],
    'retention_status' => [
        'selesai' => 'Done',
        'tindak_lanjut' => 'Needs Follow Up',
    ],
    'whatsapp_template_category' => [
        'general' => 'General',
        'follow_up' => 'Follow Up',
        'proposal' => 'Proposal',
        'contract' => 'Contract',
        'payment' => 'Payment',
        'retention' => 'Retention',
    ],
];
