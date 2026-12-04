type StatusBadgeProps = {
    status: 'active' | 'pending' | 'suspended' | 'graduated' | 'archived' | 'published' | 'draft';
    label?: string;
};

const styles = {
    active: 'badge-success',
    pending: 'badge-warning',
    suspended: 'badge-error',
    graduated: 'badge-info',
    archived: 'badge-neutral',
    published: 'badge-success',
    draft: 'badge-warning',
};

const labels = {
    active: 'Actif',
    pending: 'En attente',
    suspended: 'Suspendu',
    graduated: 'Diplômé',
    archived: 'Archivé',
    published: 'Publié',
    draft: 'Brouillon',
};

/**
 * Présente un statut avec une couleur et un libellé adaptés à sa valeur métier.
 */
export default function StatusBadge({ status, label }: StatusBadgeProps) {
    return (
        <span className={`badge rounded-full px-3 py-3 text-xs font-semibold ${styles[status]}`}>
            {label ?? labels[status]}
        </span>
    );
}
