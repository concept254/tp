const parse = (d) => (typeof d === 'string' && d.length === 10 ? new Date(`${d}T00:00:00`) : new Date(d));

export const fmtDate = (d, withYear = true) =>
    d ? parse(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', ...(withYear ? { year: 'numeric' } : {}) }) : '—';

export const fmtDateTime = (d) =>
    d ? parse(d).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—';

export const fmtTime = (d) => parse(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });

export const timeAgo = (d) => {
    if (!d) return 'never';
    const s = Math.round((Date.now() - parse(d).getTime()) / 1000);
    if (s < 45) return 'just now';
    if (s < 3600) return `${Math.round(s / 60)} min ago`;
    if (s < 86400) return `${Math.round(s / 3600)} h ago`;
    if (s < 86400 * 7) return `${Math.round(s / 86400)} d ago`;
    return fmtDate(d, parse(d).getFullYear() !== new Date().getFullYear());
};

export const bytes = (n) => {
    if (n < 1024) return `${n} B`;
    if (n < 1048576) return `${(n / 1024).toFixed(0)} KB`;
    return `${(n / 1048576).toFixed(1)} MB`;
};

export const todayISO = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

/** "Due in 3 days" / "2 days overdue" with a tone for colouring. */
export const dueInfo = (date, status) => {
    if (!date) return { text: 'No deadline', tone: 'text-ink-faint' };
    if (status === 'done') return { text: fmtDate(date, false), tone: 'text-ink-muted' };
    const diff = Math.round((parse(date) - parse(todayISO())) / 86400000);
    if (diff < 0) return { text: `${-diff} day${diff === -1 ? '' : 's'} overdue`, tone: 'text-brick-500 font-semibold' };
    if (diff === 0) return { text: 'Due today', tone: 'text-brass-700 font-semibold' };
    if (diff === 1) return { text: 'Due tomorrow', tone: 'text-brass-700' };
    if (diff <= 7) return { text: `Due in ${diff} days`, tone: 'text-ink-soft' };
    return { text: fmtDate(date, false), tone: 'text-ink-muted' };
};

export const STATUS = {
    todo: { label: 'To do', icon: 'circle', cls: 'bg-pine-50 text-ink-soft', dot: 'bg-ink-faint' },
    in_progress: { label: 'In progress', icon: 'circle-dot', cls: 'bg-pine-100 text-pine-800', dot: 'bg-pine-500' },
    review: { label: 'In review', icon: 'eye', cls: 'bg-brass-100 text-brass-700', dot: 'bg-brass-500' },
    done: { label: 'Done', icon: 'circle-check', cls: 'bg-moss-100 text-moss-600', dot: 'bg-moss-500' },
};

export const PROJECT_STATUS = {
    planning: { label: 'Planning', cls: 'bg-pine-50 text-ink-soft' },
    active: { label: 'Active', cls: 'bg-pine-100 text-pine-800' },
    on_hold: { label: 'On hold', cls: 'bg-brass-100 text-brass-700' },
    completed: { label: 'Completed', cls: 'bg-moss-100 text-moss-600' },
};

export const PRIORITY = {
    low: { label: 'Low', cls: 'text-ink-muted', icon: 'flag' },
    medium: { label: 'Medium', cls: 'text-pine-600', icon: 'flag' },
    high: { label: 'High', cls: 'text-brass-600', icon: 'flag' },
    urgent: { label: 'Urgent', cls: 'text-brick-500', icon: 'flame' },
};

export const ROLE = {
    super_admin: { label: 'Super admin', cls: 'bg-brass-100 text-brass-700' },
    admin: { label: 'Administrator', cls: 'bg-pine-100 text-pine-800' },
    employee: { label: 'Employee', cls: 'bg-pine-50 text-ink-soft' },
};

export const greeting = () => {
    const h = new Date().getHours();
    return h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening';
};
