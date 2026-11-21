/* FICHIER MAINTENABLE : resources/js/Pages/Dashboard.tsx */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import React from 'react';

// 1. Définition des interfaces TypeScript
// SECTION FRANCAISE : type FacultyStat — definit la structure TypeScript des informations utilisees dans cette partie.
interface FacultyStat {
    name: string;
    count: number;
}

// SECTION FRANCAISE : type MonthlyStat — definit la structure TypeScript des informations utilisees dans cette partie.
interface MonthlyStat {
    month: string;
    count: number;
}

// SECTION FRANCAISE : type StudentUser — definit la structure TypeScript des informations utilisees dans cette partie.
interface StudentUser {
    first_name: string;
    last_name: string;
}

// SECTION FRANCAISE : type StudentEnrollment — definit la structure TypeScript des informations utilisees dans cette partie.
interface StudentEnrollment {
    faculty?: {
        name: string;
    };
}

// SECTION FRANCAISE : type Student — definit la structure TypeScript des informations utilisees dans cette partie.
interface Student {
    id: string | number;
    registration_number?: string;
    status?: string;
    user?: StudentUser;
    enrollments?: StudentEnrollment[];
}

// SECTION FRANCAISE : type DashboardProps — definit la structure TypeScript des informations utilisees dans cette partie.
interface DashboardProps {
    stats?: any;
    studentsByFaculty?: FacultyStat[];
    monthlyRegistrations?: MonthlyStat[];
    recentStudents?: Student[];
}

// 2. Application des types dans la signature du composant
// SECTION FRANCAISE : fonction Dashboard — prepare les donnees ou gere une interaction utilisateur de cet ecran.
export default function Dashboard({
    stats,
    studentsByFaculty = [],
    monthlyRegistrations = [],
    recentStudents = [],
}: DashboardProps) {

    // Utilisation typée des maps
    const facultyLabels = studentsByFaculty.map((f) => f.name);
    const facultyData = studentsByFaculty.map((f) => f.count);

    const monthlyLabels = monthlyRegistrations.map((r) => r.month);
    const monthlyData = monthlyRegistrations.map((r) => r.count);

    return (
        <div>
            {/* ... reste du code ... */}

            {/* Correction du colSpan ligne 215 : utiliser un nombre {4} et non une chaîne "4" */}
            <td colSpan={4} className="p-4 text-center text-slate-400 text-xs">
                Aucun étudiant récent trouvé.
            </td>
        </div>
    );
}

// export default function Dashboard() {
//     return (
//         <AuthenticatedLayout
//             header={
//                 <h2 className="text-xl font-semibold leading-tight text-gray-800">
//                     Dashboard
//                 </h2>
//             }
//         >
//             <Head title="Dashboard" />

//             <div className="py-12">
//                 <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
//                     <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
//                         <div className="p-6 text-gray-900">
//                             You're logged in!
//                         </div>
//                     </div>
//                 </div>
//             </div>
//         </AuthenticatedLayout>
//     );
// }
