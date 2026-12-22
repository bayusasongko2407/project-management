import type { CurrencyDisplay } from '@/api/engineering';
export type Kind = 'ope' | 'project';
type Person = { id: string; name: string; roles: string[] };
export type OpeType = {
    key: string;
    name: string;
    active: boolean;
    required_categories: string[];
};
export type Org = {
    department_id: number;
    department_name: string;
    department_code: string;
    division_id: number;
    division_name: string;
    division_code: string;
    plant_id: number;
    plant_name: string;
    plant_code: string;
    budget_prefix: string;
};
type ProjectRevision = {
    proposed_revision?: number;
    id: number;
    reason: string;
    status: string;
    version: number;
    created_by: number;
    proposer_name: string | null;
    decided_by: number | null;
    reviewer_name: string | null;
    decision_reason: string | null;
    created_at: string;
    updated_at: string;
    changes: {
        field: string;
        before: string | number | null;
        after: string | number | null;
        current: string | number | null;
        conflict: boolean;
    }[];
};
export type ProjectCancellationImpact = Record<
    | 'open_tasks'
    | 'rab_items'
    | 'spp_in_process'
    | 'active_allocations'
    | 'recorded_spp'
    | 'approved_spp',
    number
>;

type ProjectInitiative = {
    id: number;
    name: string;
    brief: string | null;
    manager_id: number;
    manager_name: string;
    drafter_id: number;
    drafter_name: string;
    project_id: number | null;
    version: number;
    cancelled_at: string | null;
};

export type Work = {
    project_status?: 'draft' | 'approved' | 'postponed' | 'cancelled';
    active_revision?: number | null;
    direct_draft?: boolean;
    draft_ready?: boolean;
    can_edit_project?: boolean;
    project_initiative?: ProjectInitiative | null;
    can_operate?: boolean;
    can_operate_team?: boolean;
    project_cancellation_review?: {
        impact: ProjectCancellationImpact;
        pending_revision: boolean;
        review_hash: string;
    } | null;
    id: string;
    kind: Kind;
    title?: string;
    name?: string;
    number?: string;
    code?: string;
    version: number;
    approval_status: string;
    work_status: string;
    status?: string;
    can_upload_followup?: boolean;
    leader_id: number | null;
    leader_name: string | null;
    requester_name: string;
    organization: Org | null;
    request_date?: string;
    temporary_number: string;
    created_at: string;
    location: string | null;
    priority?: string;
    required_date?: string;
    background?: string;
    current_condition?: string;
    expected_condition?: string;
    classification?: string;
    budget_year?: number;
    target_date?: string;
    target_overdue?: boolean;
    scope?: string;
    specification?: string | null;
    ope_type_key?: string | null;
    ope_type_name?: string | null;
    ope_revision_ready?: boolean;
    ope_revision?: {
        stage: 'manager' | 'client';
        proposal: {
            before: Record<string, string | null>;
            after: Record<string, string | null>;
            proposed_by: number;
            proposal_reason: string;
        };
    } | null;
    acceptance_criteria?: string;
    area_department_id?: number;
    requester_id?: number;
    created_by?: number;
    history: {
        version: number;
        event: string;
        actor_id: number;
        actor_name?: string;
        reason: string | null;
        created_at: string;
        approval_from?: string;
        approval_to?: string;
        work_from?: string;
        work_to?: string;
        impact_review?: string | null;
        cancellation_impact?: ProjectCancellationImpact | null;
    }[];
    cancellation_request?: {
        actor_id: number;
        actor_name: string | null;
        reason: string;
        created_at: string;
    } | null;
    return_request?: {
        reason: string;
        created_at: string;
    } | null;
    revisions: ProjectRevision[];
    members: { id: number; name: string; active: boolean }[];
    team_ready?: boolean;
    project_team?: {
        id: number;
        name: string;
        active: boolean;
        account_active: boolean;
        category: 'direct' | 'indirect' | null;
    }[];
};
export type Options = {
    organization: Org | null;
    project_areas: Org[];
    project_drafts?: { ready: boolean; can_create: boolean };
    people: Person[];
    ope_types_ready: boolean;
    ope_types: OpeType[];
    integration: { enabled: boolean; state: string; data_complete: boolean };
};
export type PlanNode = {
    key: string;
    parent_key: string | null;
    title: string;
    weight: string;
};
export type PlanTask = {
    id?: string;
    version?: number;
    key: string;
    node_key: string;
    title: string;
    assignee_id: string;
    start_date: string;
    due_date: string;
    weight: string;
    effort_points?: number | string | null;
    predecessors: string[];
    status?: string;
    reported?: string | null;
    verified?: string | null;
    can_report?: boolean;
    can_verify?: boolean;
};
export type PlanMilestone = {
    key: string;
    node_key?: string | null;
    delay_days?: number | null;
    title: string;
    planned_date: string;
    criteria: string;
    actual_date?: string | null;
};
export type SchedulePoint = { date: string; percent: string };
export type ProjectAssignment = {
    key: string;
    title: string;
    description: string | null;
    assignee_ids: number[];
    start_date: string;
    due_date: string;
    subtasks: ProjectAssignment[];
};
export type Plan = {
    project_tasks?: ProjectAssignment[];
    can_edit_tasks?: boolean;
    id: string | null;
    version: number;
    active: boolean;
    weight_suggestion?:
        | 'manual'
        | 'equal'
        | 'task_count'
        | 'duration'
        | 'effort';
    nodes: PlanNode[];
    tasks: PlanTask[];
    milestones: PlanMilestone[];
    progress: string | null;
    milestone_links_ready?: boolean;
    schedule_points?: SchedulePoint[];
    schedule_as_of?: string | null;
    planned_progress?: string | null;
    schedule_variance?: string | null;
};

export type MaterialUnit = {
    code: string;
    name: string;
    group: string | null;
    order: number;
    active: boolean;
};

export type MaterialUnitCatalog = { version: number; value: MaterialUnit[] };

export type Currency = CurrencyDisplay & {
    code: string;
    name: string;
    symbol: string;
    order: number;
    active: boolean;
};

export type CurrencyCatalog = { version: number; value: Currency[] };
