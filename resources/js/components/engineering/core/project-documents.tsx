import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Me } from '@/api/engineering';
import type { Work, Options } from './types';
import WorkFiles from './files';
import ProjectSummary from './project-summary';
import Completion from './completion';

export default function ProjectDocuments({
    work,
    me,
    options,
    refresh,
    url,
}: {
    work: Work;
    me: Me;
    options: Options;
    refresh: () => void;
    url: string;
}) {
    const params = new URL(url, 'http://localhost').searchParams;
    const project = work.kind === 'project' && !me.roles.includes('client');
    const legacyTarget =
        typeof window !== 'undefined' &&
        /^#(bast_release|closeout)-/.test(window.location.hash);
    const completion =
        project &&
        (params.get('section') === 'completion' ||
            (!params.has('section') && legacyTarget));
    function navigate(section: string) {
        const next = new URL(url, 'http://localhost');
        next.searchParams.set('section', section);
        router.replace({
            url: next.pathname + next.search,
            preserveScroll: true,
            preserveState: true,
        });
    }
    return (
        <div className="min-w-0 space-y-4">
            {project && (
                <nav
                    className="flex flex-wrap gap-2 border-b pb-2"
                    aria-label="Bagian dokumen Project"
                >
                    <Button
                        variant={!completion ? 'default' : 'outline'}
                        aria-pressed={!completion}
                        onClick={() => navigate('documents')}
                    >
                        Dokumen
                    </Button>
                    <Button
                        variant={completion ? 'default' : 'outline'}
                        aria-pressed={completion}
                        onClick={() => navigate('completion')}
                    >
                        Penyelesaian
                    </Button>
                </nav>
            )}
            <div hidden={completion} className="min-w-0 space-y-4">
                <WorkFiles
                    work={work}
                    me={me}
                    refresh={refresh}
                    options={options}
                />
                {project &&
                    (me.business_monitor ||
                        me.permissions.includes('reports.view')) && (
                        <ProjectSummary id={work.id} />
                    )}
            </div>
            {project && completion && (
                <Completion
                    work={work}
                    me={me}
                    options={options}
                    refresh={refresh}
                />
            )}
        </div>
    );
}
