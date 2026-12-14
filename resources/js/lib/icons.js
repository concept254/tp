import {
    LayoutDashboard, ListChecks, FolderKanban, CalendarDays, MessageSquare, Bell, Users, UserPlus, Plus, X, Check,
    CircleCheck, Circle, CircleDot, Clock, TriangleAlert, Flag, Flame, Paperclip, FileText, FileImage, File as FileIcon, Download,
    Trash2, Pencil, Upload, Send, LogOut, Menu, ChevronLeft, ChevronRight, ChevronDown, TrendingUp, ChartColumn, Activity,
    Eye, EyeOff, KeyRound, Mail, Phone, Briefcase, Lightbulb, Building2, LoaderCircle, Power, ShieldCheck, Hash, Timer, Target,
    Sparkles, Info, Copy, UserCheck, UserX, Search, LayoutGrid, List, CheckCheck, Camera, Lock, Calendar, Milestone,
    FolderPlus, ClipboardList, Hourglass, MessageCirclePlus, UserRound, Trophy, Gauge, History, ArrowRight, Inbox, Image as ImageIcon,
    GripVertical, BadgeCheck, Home, Layers, Rocket, ClipboardCheck, RotateCcw, Smile,
} from 'lucide-vue-next';

export const icons = {
    'layout-dashboard': LayoutDashboard, 'list-checks': ListChecks, 'folder-kanban': FolderKanban, 'calendar-days': CalendarDays,
    'message-square': MessageSquare, bell: Bell, users: Users, 'user-plus': UserPlus, plus: Plus, x: X, check: Check,
    'circle-check': CircleCheck, circle: Circle, 'circle-dot': CircleDot, clock: Clock, 'alert-triangle': TriangleAlert, flag: Flag,
    flame: Flame, paperclip: Paperclip, 'file-text': FileText, 'file-image': FileImage, file: FileIcon, download: Download,
    trash: Trash2, pencil: Pencil, upload: Upload, send: Send, 'log-out': LogOut, menu: Menu, 'chevron-left': ChevronLeft,
    'chevron-right': ChevronRight, 'chevron-down': ChevronDown, 'trending-up': TrendingUp, 'bar-chart': ChartColumn, activity: Activity,
    eye: Eye, 'eye-off': EyeOff, key: KeyRound, mail: Mail, phone: Phone, briefcase: Briefcase, lightbulb: Lightbulb,
    building: Building2, loader: LoaderCircle, power: Power, shield: ShieldCheck, hash: Hash, timer: Timer, target: Target,
    sparkles: Sparkles, info: Info, copy: Copy, 'user-check': UserCheck, 'user-x': UserX, search: Search, grid: LayoutGrid, list: List,
    'check-check': CheckCheck, camera: Camera, lock: Lock, calendar: Calendar, milestone: Milestone, 'folder-plus': FolderPlus,
    'clipboard-list': ClipboardList, hourglass: Hourglass, 'message-plus': MessageCirclePlus, user: UserRound, trophy: Trophy,
    gauge: Gauge, history: History, 'arrow-right': ArrowRight, inbox: Inbox, image: ImageIcon, grip: GripVertical, badge: BadgeCheck,
    home: Home, layers: Layers, rocket: Rocket, 'clipboard-check': ClipboardCheck, undo: RotateCcw, smile: Smile,
};

/** Icon (and colour) used for each kind of activity / notification. */
export const ACTION_ICON = {
    'project.created': ['folder-plus', 'bg-pine-100 text-pine-700'],
    'project.updated': ['pencil', 'bg-pine-50 text-pine-600'],
    'project.deleted': ['trash', 'bg-brick-100 text-brick-500'],
    'task.created': ['clipboard-list', 'bg-pine-100 text-pine-700'],
    'task.updated': ['pencil', 'bg-pine-50 text-pine-600'],
    'task.assigned': ['target', 'bg-brass-100 text-brass-700'],
    'task.deleted': ['trash', 'bg-brick-100 text-brick-500'],
    'task.due_soon': ['hourglass', 'bg-brass-100 text-brass-700'],
    'task.overdue': ['alert-triangle', 'bg-brick-100 text-brick-500'],
    'milestone.created': ['milestone', 'bg-pine-100 text-pine-700'],
    'milestone.done': ['circle-check', 'bg-moss-100 text-moss-600'],
    'milestone.reopened': ['undo', 'bg-brass-100 text-brass-700'],
    'progress.added': ['history', 'bg-pine-100 text-pine-700'],
    'progress.updated': ['pencil', 'bg-pine-50 text-pine-600'],
    'file.uploaded': ['paperclip', 'bg-brass-100 text-brass-700'],
    'file.deleted': ['trash', 'bg-brick-100 text-brick-500'],
};
export const actionIcon = (a) => ACTION_ICON[a] ?? ['bell', 'bg-pine-50 text-pine-600'];
