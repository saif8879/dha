export default function DashboardPreview({ className }: { className: string }) {
    return (
        <div className={`bg-slate-50 text-slate-800 ${className}`}>
            <div className="flex items-center gap-2 border-b border-blue-100 bg-white px-4 py-3">
                <img src="/assets/images/logo-mark.png?v=2" alt="" className="size-5 object-contain" />
                <span className="text-sm font-bold">Dhanode dashboard preview</span>
            </div>
            <div className="grid gap-2 p-3 sm:grid-cols-3">
                {['Leads', 'Conversations', 'Appointments'].map((label) => (
                    <div key={label} className="rounded-xl border border-blue-100 bg-white p-3 text-xs font-semibold">
                        {label}
                    </div>
                ))}
            </div>
            <div className="mx-3 mb-3 rounded-xl border border-blue-100 bg-white p-3">
                <div className="text-xs font-semibold">Lead pipeline</div>
                <div className="mt-3 grid grid-cols-3 gap-2 text-xs">
                    {['New', 'Qualified', 'Follow-up'].map((stage) => (
                        <div key={stage} className="rounded-lg bg-blue-50 p-2 text-blue-900">
                            {stage}
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
