import { Fragment } from 'react';
import type { ReactNode } from 'react';

type Column<Row> = {
    key: string;
    label: string;
    render: (row: Row) => ReactNode;
};

export function StructuredList<Row>({
    caption,
    rows,
    columns,
    rowKey,
    rowDetail,
}: {
    caption: string;
    rows: Row[];
    columns: Column<Row>[];
    rowKey: (row: Row) => string | number;
    rowDetail?: (row: Row) => ReactNode;
}) {
    if (!rows.length) return null;
    return (
        <>
            <div
                className={`overflow-x-auto rounded-lg border ${rowDetail ? '' : 'hidden md:block'}`}
                tabIndex={0}
                aria-label={caption}
            >
                <table className="w-full min-w-[42rem] text-left text-sm">
                    <caption className="sr-only">{caption}</caption>
                    <thead>
                        <tr>
                            {columns.map((column) => (
                                <th key={column.key} scope="col">
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => {
                            const detail = rowDetail?.(row);
                            return (
                                <Fragment key={rowKey(row)}>
                                    <tr
                                        className={
                                            detail ? 'bg-muted/30' : undefined
                                        }
                                    >
                                        {columns.map((column) => (
                                            <td
                                                key={column.key}
                                                className="align-top"
                                            >
                                                {column.render(row)}
                                            </td>
                                        ))}
                                    </tr>
                                    {detail && (
                                        <tr>
                                            <td
                                                colSpan={columns.length}
                                                className="bg-muted/20"
                                            >
                                                <div className="min-w-0">
                                                    {detail}
                                                </div>
                                            </td>
                                        </tr>
                                    )}
                                </Fragment>
                            );
                        })}
                    </tbody>
                </table>
            </div>
            {!rowDetail && (
                <ul
                    aria-label={caption}
                    className="divide-y rounded-lg border md:hidden"
                >
                    {rows.map((row) => (
                        <li key={rowKey(row)} className="p-4">
                            <dl className="grid gap-3">
                                {columns.map((column) => (
                                    <div
                                        key={column.key}
                                        className="grid grid-cols-[7rem_minmax(0,1fr)] items-start gap-3 text-sm"
                                    >
                                        <dt className="text-muted-foreground">
                                            {column.label}
                                        </dt>
                                        <dd className="min-w-0 break-words">
                                            {column.render(row)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
