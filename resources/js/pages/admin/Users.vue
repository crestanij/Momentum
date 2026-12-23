<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, SharedData } from '@/types';
import AdminUserController from '@actions/App/Http/Controllers/Admin/UserController';
import { index as adminUsersIndex } from '@routes/admin/users/index';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Check, Copy, KeyRound, Pencil, RefreshCw, Search, ShieldCheck, Trash2, UserPlus, Users as UsersIcon } from '@lucide/vue';
import { computed, ref } from 'vue';

interface AdminUserRow {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    email_verified_at: string | null;
    created_at: string | null;
    exercises_count: number;
    programs_count: number;
    workout_logs_count: number;
}

const props = defineProps<{
    users: AdminUserRow[];
    stats: {
        total_users: number;
        admin_count: number;
        total_logs: number;
    };
}>();

const page = usePage<SharedData>();
const currentUserId = computed(() => page.props.auth.user.id);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: adminUsersIndex.url() },
    { title: 'Users', href: adminUsersIndex.url() },
];

const searchQuery = ref('');

const filteredUsers = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    if (!query) {
        return props.users;
    }

    return props.users.filter(
        (user) =>
            user.name.toLowerCase().includes(query) ||
            user.email.toLowerCase().includes(query),
    );
});

const createOpen = ref(false);
const editOpen = ref(false);
const resetOpen = ref(false);
const deleteOpen = ref(false);
const selectedUser = ref<AdminUserRow | null>(null);
const copiedCreate = ref(false);
const copiedReset = ref(false);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    is_admin: false as boolean,
});

const editForm = useForm({
    name: '',
    email: '',
    is_admin: false as boolean,
});

const resetForm = useForm({
    password: '',
    password_confirmation: '',
});

const deleteForm = useForm({});

const isLastAdminSelected = computed(() => {
    if (!selectedUser.value?.is_admin) {
        return false;
    }

    return props.stats.admin_count <= 1;
});

function isLastAdmin(user: AdminUserRow): boolean {
    return user.is_admin && props.stats.admin_count <= 1;
}

function generateStrongPassword(length = 16): string {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*';
    const values = new Uint32Array(length);
    crypto.getRandomValues(values);

    return Array.from(values, (v) => chars[v % chars.length]).join('');
}

async function copyText(text: string, target: 'create' | 'reset') {
    if (!text) {
        return;
    }

    try {
        await navigator.clipboard.writeText(text);
        if (target === 'create') {
            copiedCreate.value = true;
            setTimeout(() => {
                copiedCreate.value = false;
            }, 2000);
        } else {
            copiedReset.value = true;
            setTimeout(() => {
                copiedReset.value = false;
            }, 2000);
        }
    } catch {
        // Clipboard API may be unavailable in non-HTTPS contexts
    }
}

function openCreate() {
    createForm.reset();
    createForm.clearErrors();
    createForm.is_admin = false;
    copiedCreate.value = false;
    createOpen.value = true;
}

function fillRandomCreatePassword() {
    const generated = generateStrongPassword();
    createForm.password = generated;
    createForm.password_confirmation = generated;
}

function submitCreate() {
    createForm.post(AdminUserController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

function openEdit(user: AdminUserRow) {
    selectedUser.value = user;
    editForm.clearErrors();
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.is_admin = user.is_admin;
    editOpen.value = true;
}

function submitEdit() {
    if (!selectedUser.value) {
        return;
    }

    editForm.patch(AdminUserController.update.url(selectedUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function openResetPassword(user: AdminUserRow) {
    selectedUser.value = user;
    resetForm.reset();
    resetForm.clearErrors();
    copiedReset.value = false;
    resetOpen.value = true;
}

function fillRandomResetPassword() {
    const generated = generateStrongPassword();
    resetForm.password = generated;
    resetForm.password_confirmation = generated;
}

function submitResetPassword() {
    if (!selectedUser.value) {
        return;
    }

    resetForm.post(AdminUserController.resetPassword.url(selectedUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            resetOpen.value = false;
            resetForm.reset();
        },
    });
}

function openDelete(user: AdminUserRow) {
    selectedUser.value = user;
    deleteForm.clearErrors();
    deleteOpen.value = true;
}

function submitDelete() {
    if (!selectedUser.value) {
        return;
    }

    deleteForm.delete(AdminUserController.destroy.url(selectedUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false;
        },
    });
}

function formatCreatedAt(iso: string | null): string {
    if (!iso) {
        return '—';
    }

    return new Date(iso).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="User Management — Admin" />

        <AdminLayout>
            <div class="space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="size-5 text-emerald-600 dark:text-emerald-400" />
                        <h1 class="text-2xl font-bold tracking-tight">User Management</h1>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Create accounts, manage administrator roles, and reset passwords locally without outbound email.
                    </p>
                </div>

                <Button class="min-h-11 gap-2 self-start sm:self-auto" @click="openCreate">
                    <UserPlus class="size-4" />
                    Create User
                </Button>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <Card>
                    <CardHeader class="pb-2">
                        <CardDescription>Total Users</CardDescription>
                        <CardTitle class="text-2xl">{{ stats.total_users }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-2">
                        <CardDescription>Administrators</CardDescription>
                        <CardTitle class="text-2xl">{{ stats.admin_count }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-2">
                        <CardDescription>Total Logged Sets</CardDescription>
                        <CardTitle class="text-2xl">{{ stats.total_logs }}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <Card>
                <CardHeader class="gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <UsersIcon class="size-4 text-muted-foreground" />
                            Accounts ({{ filteredUsers.length }})
                        </CardTitle>
                        <CardDescription>
                            Resetting a user's password immediately signs out their active sessions.
                        </CardDescription>
                    </div>

                    <div class="relative w-full sm:w-64">
                        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Filter by name or email…"
                            class="pl-9"
                        />
                    </div>
                </CardHeader>

                <CardContent class="space-y-3">
                    <div
                        v-if="filteredUsers.length === 0"
                        class="rounded-lg border border-dashed py-10 text-center text-sm text-muted-foreground"
                    >
                        No accounts match your filter.
                    </div>

                    <div
                        v-for="user in filteredUsers"
                        :key="user.id"
                        class="flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-4 transition-colors sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-semibold">{{ user.name }}</span>
                                <Badge v-if="user.is_admin" class="bg-emerald-600 text-white hover:bg-emerald-600">
                                    Admin
                                </Badge>
                                <Badge v-else variant="secondary">User</Badge>
                                <Badge v-if="user.id === currentUserId" variant="outline">You</Badge>
                            </div>
                            <p class="truncate text-sm text-muted-foreground">{{ user.email }}</p>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                <span>{{ user.exercises_count }} exercises</span>
                                <span>•</span>
                                <span>{{ user.programs_count }} programmes</span>
                                <span>•</span>
                                <span>{{ user.workout_logs_count }} logs</span>
                                <span>•</span>
                                <span>Joined {{ formatCreatedAt(user.created_at) }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                class="min-h-11 gap-1.5 sm:min-h-9"
                                @click="openEdit(user)"
                            >
                                <Pencil class="size-3.5" />
                                Edit
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                class="min-h-11 gap-1.5 sm:min-h-9"
                                @click="openResetPassword(user)"
                            >
                                <KeyRound class="size-3.5" />
                                Reset Password
                            </Button>
                            <Button
                                variant="destructive"
                                size="sm"
                                class="min-h-11 gap-1.5 sm:min-h-9"
                                :disabled="user.id === currentUserId || isLastAdmin(user)"
                                :title="
                                    user.id === currentUserId
                                        ? 'You cannot delete your own account here'
                                        : isLastAdmin(user)
                                          ? 'Cannot delete the last administrator'
                                          : 'Delete user'
                                "
                                @click="openDelete(user)"
                            >
                                <Trash2 class="size-3.5" />
                                Delete
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Create User Dialog -->
        <Dialog v-model:open="createOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Create User Account</DialogTitle>
                    <DialogDescription>
                        Add a new user directly without requiring email verification.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div class="grid gap-2">
                        <Label for="create-name">Name</Label>
                        <Input id="create-name" v-model="createForm.name" required placeholder="Alex Morgan" />
                        <InputError :message="createForm.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="create-email">Email</Label>
                        <Input
                            id="create-email"
                            v-model="createForm.email"
                            type="email"
                            required
                            placeholder="alex@example.com"
                        />
                        <InputError :message="createForm.errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="create-password">Password</Label>
                            <div class="flex items-center gap-1">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 gap-1 px-2 text-xs"
                                    @click="fillRandomCreatePassword"
                                >
                                    <RefreshCw class="size-3" />
                                    Generate
                                </Button>
                                <Button
                                    v-if="createForm.password"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 gap-1 px-2 text-xs"
                                    @click="copyText(createForm.password, 'create')"
                                >
                                    <Check v-if="copiedCreate" class="size-3 text-emerald-600" />
                                    <Copy v-else class="size-3" />
                                    {{ copiedCreate ? 'Copied' : 'Copy' }}
                                </Button>
                            </div>
                        </div>
                        <Input
                            id="create-password"
                            v-model="createForm.password"
                            type="text"
                            autocomplete="new-password"
                            required
                            placeholder="Minimum 8 characters"
                        />
                        <InputError :message="createForm.errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="create-password-confirm">Confirm Password</Label>
                        <Input
                            id="create-password-confirm"
                            v-model="createForm.password_confirmation"
                            type="text"
                            autocomplete="new-password"
                            required
                            placeholder="Repeat password"
                        />
                    </div>

                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-border p-3">
                        <Checkbox
                            :checked="createForm.is_admin"
                            @update:checked="(val) => (createForm.is_admin = Boolean(val))"
                        />
                        <div class="space-y-0.5">
                            <div class="text-sm font-medium">Administrator privileges</div>
                            <div class="text-xs text-muted-foreground">
                                Allow this user to access Admin User Management.
                            </div>
                        </div>
                    </label>

                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="createOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="createForm.processing">Create User</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit User Dialog -->
        <Dialog v-model:open="editOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit Account</DialogTitle>
                    <DialogDescription>
                        Update profile details or administrator access for {{ selectedUser?.email }}.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="grid gap-2">
                        <Label for="edit-name">Name</Label>
                        <Input id="edit-name" v-model="editForm.name" required />
                        <InputError :message="editForm.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="edit-email">Email</Label>
                        <Input id="edit-email" v-model="editForm.email" type="email" required />
                        <InputError :message="editForm.errors.email" />
                    </div>

                    <label
                        class="flex items-center gap-3 rounded-lg border border-border p-3"
                        :class="isLastAdminSelected ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'"
                    >
                        <Checkbox
                            :checked="editForm.is_admin"
                            :disabled="isLastAdminSelected"
                            @update:checked="(val) => (editForm.is_admin = Boolean(val))"
                        />
                        <div class="space-y-0.5">
                            <div class="text-sm font-medium">Administrator privileges</div>
                            <div class="text-xs text-muted-foreground">
                                {{
                                    isLastAdminSelected
                                        ? 'At least one administrator must remain.'
                                        : 'Allow this user to manage all Momentum accounts.'
                                }}
                            </div>
                        </div>
                    </label>
                    <InputError :message="editForm.errors.is_admin" />

                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="editOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="editForm.processing">Save Changes</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Reset Password Dialog -->
        <Dialog v-model:open="resetOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Reset Password</DialogTitle>
                    <DialogDescription>
                        Set a new password for <strong>{{ selectedUser?.email }}</strong>. Their existing sessions will be signed out.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitResetPassword">
                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="reset-password">New Password</Label>
                            <div class="flex items-center gap-1">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 gap-1 px-2 text-xs"
                                    @click="fillRandomResetPassword"
                                >
                                    <RefreshCw class="size-3" />
                                    Generate
                                </Button>
                                <Button
                                    v-if="resetForm.password"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-7 gap-1 px-2 text-xs"
                                    @click="copyText(resetForm.password, 'reset')"
                                >
                                    <Check v-if="copiedReset" class="size-3 text-emerald-600" />
                                    <Copy v-else class="size-3" />
                                    {{ copiedReset ? 'Copied' : 'Copy' }}
                                </Button>
                            </div>
                        </div>
                        <Input
                            id="reset-password"
                            v-model="resetForm.password"
                            type="text"
                            autocomplete="new-password"
                            required
                            placeholder="Minimum 8 characters"
                        />
                        <InputError :message="resetForm.errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="reset-password-confirm">Confirm New Password</Label>
                        <Input
                            id="reset-password-confirm"
                            v-model="resetForm.password_confirmation"
                            type="text"
                            autocomplete="new-password"
                            required
                            placeholder="Repeat new password"
                        />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="resetOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="resetForm.processing">Update Password</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete User Confirmation Dialog -->
        <Dialog v-model:open="deleteOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete User Account?</DialogTitle>
                    <DialogDescription>
                        This will permanently delete <strong>{{ selectedUser?.name }}</strong> ({{ selectedUser?.email }}) along with all of
                        their exercises ({{ selectedUser?.exercises_count ?? 0 }}), programmes ({{ selectedUser?.programs_count ?? 0 }}), and
                        workout logs ({{ selectedUser?.workout_logs_count ?? 0 }}).
                    </DialogDescription>
                </DialogHeader>

                <InputError :message="(deleteForm.errors as Record<string, string>).user" />

                <DialogFooter>
                    <Button type="button" variant="secondary" @click="deleteOpen = false">Cancel</Button>
                    <Button variant="destructive" :disabled="deleteForm.processing" @click="submitDelete">
                        Delete Account
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        </AdminLayout>
    </AppLayout>
</template>
