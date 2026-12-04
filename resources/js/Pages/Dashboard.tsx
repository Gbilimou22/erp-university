import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import React from 'react';
interface FacultyStat {
    name: string;
    count: number;
}
interface MonthlyStat {
    month: string;
    count: number;
}
interface StudentUser {
    first_name: string;
    last_name: string;
}
interface StudentEnrollment {
    faculty?: {
        name: string;
    };
}
interface Student {
    id: string | number;
    registration_number?: string;
    status?: string;
    user?: StudentUser;
    enrollments?: StudentEnrollment[];
}
interface DashboardProps {
    stats?: any;
    studentsByFaculty?: FacultyStat[];
    monthlyRegistrations?: MonthlyStat[];
    recentStudents?: Student[];
}
/**
 * Présente les informations générales accessibles depuis le tableau de bord.
 */
export default function Dashboard({
    stats,
    studentsByFaculty = [],
    monthlyRegistrations = [],
    recentStudents = [],
}: DashboardProps) {
    const facultyLabels = studentsByFaculty.map((f) => f.name);
    const facultyData = studentsByFaculty.map((f) => f.count);

    const monthlyLabels = monthlyRegistrations.map((r) => r.month);
    const monthlyData = monthlyRegistrations.map((r) => r.count);

    return (
        <div>
            <td colSpan={4} className="p-4 text-center text-slate-400 text-xs">
                Aucun étudiant récent trouvé.
            </td>
        </div>
    );
}
