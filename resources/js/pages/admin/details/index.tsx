import { Head, Link, router } from '@inertiajs/react';
import { Filter, RotateCcw, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import WorkspaceModuleTabs from '@/components/workspace-module-tabs';

type Column = {
    key: string;
    label: string;
};

type Row = {
    id: number | string;
    [key: string]: string | number | boolean | null;
};

type UserOption = {
    id: number;
    name: string;
    email: string;
};

type Filters = {
    search?: string;
    user_id?: string;
    status?: string;
};

type Props = {
    title: string;
    description: string;
    path: string;
    columns: Column[];
    rows: Row[];
    users: UserOption[];
    filters: Filters;
    statusOptions: string[];
    action?: {
        label: string;
        hrefKey: string;
    } | null;
    realtimeSearch?: boolean;
};

export default function AdminDetailsTable({
    title,
    description,
    path,
    columns,
    rows,
    users,
    filters,
    statusOptions,
    action,
    realtimeSearch = false,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [userId, setUserId] = useState(filters.user_id ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const searchTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

    // Pagination
    const [currentPage, setCurrentPage] = useState(1);
    const rowsPerPage = 10;
    const totalPages = Math.ceil(rows.length / rowsPerPage);
    const startIndex = (currentPage - 1) * rowsPerPage;
    const currentRows = rows.slice(startIndex, startIndex + rowsPerPage);

    const clearSearchTimer = () => {
        if (searchTimer.current) {
            clearTimeout(searchTimer.current);
            searchTimer.current = null;
        }
    };

    const visitFilters = (
        nextSearch: string,
        nextUserId: string,
        nextStatus: string,
    ) => {
        router.get(
            path,
            {
                search: nextSearch.trim() || undefined,
                user_id: nextUserId || undefined,
                status: nextStatus || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
        setCurrentPage(1);
    };

    useEffect(() => () => clearSearchTimer(), []);

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        clearSearchTimer();
        visitFilters(search, userId, status);
    };

    const updateSearch = (value: string) => {
        setSearch(value);

        if (!realtimeSearch) {
            return;
        }

        clearSearchTimer();
        searchTimer.current = setTimeout(
            () => visitFilters(value, userId, status),
            300,
        );
    };

    const resetFilters = () => {
        clearSearchTimer();
        setSearch('');
        setUserId('');
        setStatus('');
        router.get(path, {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title={title} />
            <div className="relative mx-auto flex min-h-screen w-full max-w-[1400px] flex-1 flex-col gap-8 p-4 md:p-8">
                <Heading title={title} description={description} />

                <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <WorkspaceModuleTabs className="flex-1" />
                    <div className="flex shrink-0 items-center gap-2 rounded-md border border-border bg-card px-4 py-2 text-sm font-medium text-muted-foreground shadow-sm">
                        <div className="h-2 w-2 animate-pulse rounded-full bg-primary" />
                        <span className="font-medium text-foreground">
                            {rows.length}
                        </span>{' '}
                        records found
                    </div>
                </div>

                <Card className="flex flex-1 flex-col overflow-hidden border border-border bg-card shadow-sm sm:rounded-md">
                    {/* Integrated Sleek Toolbar */}
                    <div className="border-b border-border bg-card p-4 md:p-6">
                        <form
                            onSubmit={applyFilters}
                            className="flex flex-col items-center justify-between gap-4 lg:flex-row"
                        >
                            <div className="flex w-full flex-1 flex-col gap-4 sm:flex-row">
                                <div className="group relative max-w-md flex-1">
                                    <Search className="pointer-events-none absolute top-1/2 left-4 h-4 w-4 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-indigo-500" />
                                    <Input
                                        id="admin_search"
                                        value={search}
                                        onChange={(event) =>
                                            updateSearch(event.target.value)
                                        }
                                        placeholder={
                                            realtimeSearch
                                                ? 'Search user, name, number, or status...'
                                                : 'Search anything...'
                                        }
                                        className="h-12 w-full rounded-full border-border bg-card pr-4 pl-11 text-foreground shadow-sm transition-all hover:bg-white focus-visible:border-primary focus-visible:ring-primary/20"
                                    />
                                </div>

                                <div className="flex flex-1 gap-4 sm:flex-none">
                                    <div className="relative min-w-[160px]">
                                        <select
                                            id="admin_user"
                                            value={userId}
                                            onChange={(event) =>
                                                setUserId(event.target.value)
                                            }
                                            className="h-12 w-full cursor-pointer appearance-none rounded-full border-border bg-card px-5 pr-10 text-sm font-medium text-muted-foreground shadow-sm transition-all hover:bg-white focus-visible:border-primary focus-visible:ring-primary/20"
                                        >
                                            <option value="">All Users</option>
                                            {users.map((user) => (
                                                <option
                                                    key={user.id}
                                                    value={user.id}
                                                >
                                                    {user.name}
                                                </option>
                                            ))}
                                        </select>
                                        <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                                            <svg
                                                className="h-4 w-4 fill-current"
                                                viewBox="0 0 20 20"
                                            >
                                                <path
                                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                    clipRule="evenodd"
                                                    fillRule="evenodd"
                                                ></path>
                                            </svg>
                                        </div>
                                    </div>

                                    <div className="relative min-w-[160px]">
                                        <select
                                            id="admin_status"
                                            value={status}
                                            onChange={(event) =>
                                                setStatus(event.target.value)
                                            }
                                            disabled={
                                                statusOptions.length === 0
                                            }
                                            className="h-12 w-full cursor-pointer appearance-none rounded-full border-border bg-card px-5 pr-10 text-sm font-medium text-muted-foreground shadow-sm transition-all hover:bg-white focus-visible:border-primary focus-visible:ring-primary/20 disabled:opacity-50"
                                        >
                                            <option value="">
                                                All Statuses
                                            </option>
                                            {statusOptions.map((option) => (
                                                <option
                                                    key={option}
                                                    value={option}
                                                >
                                                    {option.replaceAll(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </option>
                                            ))}
                                        </select>
                                        <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                                            <svg
                                                className="h-4 w-4 fill-current"
                                                viewBox="0 0 20 20"
                                            >
                                                <path
                                                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                    clipRule="evenodd"
                                                    fillRule="evenodd"
                                                ></path>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div className="flex w-full shrink-0 items-center gap-3 lg:w-auto">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={resetFilters}
                                    className="h-12 flex-1 rounded-full border-border bg-card px-6 text-muted-foreground shadow-sm transition-all hover:bg-muted/50 lg:flex-none"
                                >
                                    <RotateCcw className="mr-2 h-4 w-4" />
                                    Reset
                                </Button>
                                <Button
                                    type="submit"
                                    className="group relative h-12 flex-1 overflow-hidden rounded-full bg-primary px-8 text-primary-foreground shadow-sm transition-all hover:-translate-y-0.5 hover:bg-primary/90 lg:flex-none"
                                >
                                    <Filter className="mr-2 h-4 w-4" />
                                    <span className="font-medium tracking-wide">
                                        Filter
                                    </span>
                                </Button>
                            </div>
                        </form>
                    </div>

                    <CardContent className="flex flex-1 flex-col p-0">
                        <div className="h-full w-full overflow-x-auto">
                            <Table className="w-full min-w-[860px]">
                                <TableHeader className="sticky top-0 z-10 bg-muted/50">
                                    <TableRow>
                                        {columns.map((column, index) => (
                                            <TableHead
                                                key={column.key}
                                                className={`px-6 py-4 text-[0.65rem] font-medium tracking-widest text-muted-foreground uppercase ${index === 0 ? 'pl-8' : ''}`}
                                            >
                                                {column.label}
                                            </TableHead>
                                        ))}
                                        {action && (
                                            <TableHead className="px-6 py-4 text-right text-[0.65rem] font-medium tracking-widest text-muted-foreground uppercase">
                                                Action
                                            </TableHead>
                                        )}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.length === 0 ? (
                                        <TableRow>
                                            <TableCell
                                                colSpan={
                                                    columns.length +
                                                    (action ? 1 : 0)
                                                }
                                                className="px-6 py-16 text-center"
                                            >
                                                <div className="flex flex-col items-center justify-center text-slate-400">
                                                    <Search className="mb-4 h-10 w-10 opacity-20" />
                                                    <p className="text-base font-medium text-slate-600">
                                                        No records found
                                                    </p>
                                                    <p className="mt-1 text-sm">
                                                        Try adjusting your
                                                        filters or search query.
                                                    </p>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        currentRows.map((row) => (
                                            <TableRow
                                                key={row.id}
                                                className="group relative cursor-default transition-colors hover:bg-background"
                                            >
                                                {columns.map(
                                                    (column, index) => {
                                                        const rawValue =
                                                            row[column.key];
                                                        const value = String(
                                                            rawValue ?? '',
                                                        );

                                                        // Determine if it looks like a status for badge styling
                                                        const isStatus =
                                                            column.key
                                                                .toLowerCase()
                                                                .includes(
                                                                    'status',
                                                                ) ||
                                                            value.toLowerCase() ===
                                                                'active' ||
                                                            value.toLowerCase() ===
                                                                'inactive';

                                                        return (
                                                            <TableCell
                                                                key={column.key}
                                                                className={`relative max-w-[360px] px-6 py-4 align-middle ${index === 0 ? 'pl-8' : ''}`}
                                                            >
                                                                {index ===
                                                                    0 && (
                                                                    <div className="absolute top-0 bottom-0 left-0 w-0.5 rounded-r bg-primary opacity-0 transition-opacity group-hover:opacity-100" />
                                                                )}
                                                                {isStatus ? (
                                                                    <span
                                                                        className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[0.7rem] font-medium tracking-wider uppercase ${
                                                                            value.toLowerCase() ===
                                                                                'active' ||
                                                                            value.toLowerCase() ===
                                                                                'connected' ||
                                                                            value.toLowerCase() ===
                                                                                'completed'
                                                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                                                : value.toLowerCase() ===
                                                                                        'inactive' ||
                                                                                    value.toLowerCase() ===
                                                                                        'disconnected' ||
                                                                                    value.toLowerCase() ===
                                                                                        'failed'
                                                                                  ? 'border-rose-200 bg-rose-50 text-rose-700'
                                                                                  : 'border-slate-200 bg-slate-100 text-slate-600'
                                                                        }`}
                                                                    >
                                                                        {value}
                                                                    </span>
                                                                ) : index ===
                                                                  0 ? (
                                                                    <span className="block truncate font-medium text-foreground">
                                                                        {value}
                                                                    </span>
                                                                ) : (
                                                                    <span className="block truncate font-medium text-muted-foreground">
                                                                        {value}
                                                                    </span>
                                                                )}
                                                            </TableCell>
                                                        );
                                                    },
                                                )}
                                                {action && (
                                                    <TableCell className="px-6 py-4 text-right align-middle">
                                                        <Link
                                                            href={String(
                                                                row[
                                                                    action
                                                                        .hrefKey
                                                                ] ?? '#',
                                                            )}
                                                            className="inline-flex rounded-full border border-primary/20 bg-primary/5 px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary hover:text-primary-foreground"
                                                        >
                                                            {action.label}
                                                        </Link>
                                                    </TableCell>
                                                )}
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                        {totalPages > 1 && (
                            <div className="border-t border-border py-4">
                                <Pagination>
                                    <PaginationContent>
                                        <PaginationItem>
                                            <PaginationPrevious
                                                href="#"
                                                onClick={(e) => {
                                                    e.preventDefault();
                                                    setCurrentPage((p) =>
                                                        Math.max(1, p - 1),
                                                    );
                                                }}
                                                className={
                                                    currentPage === 1
                                                        ? 'pointer-events-none opacity-50'
                                                        : ''
                                                }
                                            />
                                        </PaginationItem>
                                        {Array.from({ length: totalPages }).map(
                                            (_, i) => (
                                                <PaginationItem key={i}>
                                                    <PaginationLink
                                                        href="#"
                                                        isActive={
                                                            currentPage ===
                                                            i + 1
                                                        }
                                                        onClick={(e) => {
                                                            e.preventDefault();
                                                            setCurrentPage(
                                                                i + 1,
                                                            );
                                                        }}
                                                    >
                                                        {i + 1}
                                                    </PaginationLink>
                                                </PaginationItem>
                                            ),
                                        )}
                                        <PaginationItem>
                                            <PaginationNext
                                                href="#"
                                                onClick={(e) => {
                                                    e.preventDefault();
                                                    setCurrentPage((p) =>
                                                        Math.min(
                                                            totalPages,
                                                            p + 1,
                                                        ),
                                                    );
                                                }}
                                                className={
                                                    currentPage === totalPages
                                                        ? 'pointer-events-none opacity-50'
                                                        : ''
                                                }
                                            />
                                        </PaginationItem>
                                    </PaginationContent>
                                </Pagination>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
