<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import AcceptInvitationController from '@/actions/App/Http/Controllers/Teams/AcceptInvitationController';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { getInitials } from '@/composables/useInitials';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { dashboard } from '@/routes';

const props = defineProps<{
    invitationId: string;
    teamName: string;
    isAlreadyMember: boolean;
}>();

defineOptions({
    layout: AuthLayout,
});

const teamInitials = computed(() => getInitials(props.teamName));
</script>

<template>
    <Head title="Accept invitation" />

    <div class="flex flex-col items-center gap-6 text-center">
        <div class="relative">
            <div
                class="flex size-16 items-center justify-center rounded-2xl bg-primary text-xl font-semibold text-primary-foreground shadow-sm"
            >
                {{ teamInitials }}
            </div>
            <div
                v-if="props.isAlreadyMember"
                class="absolute -right-1.5 -bottom-1.5 flex size-6 items-center justify-center rounded-full bg-emerald-500 text-white ring-4 ring-background"
            >
                <Check class="size-3.5" stroke-width="3" />
            </div>
        </div>

        <template v-if="props.isAlreadyMember">
            <div class="space-y-1.5">
                <h1 class="text-xl font-semibold">
                    You're already in {{ props.teamName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    You are already a member of this team. There is nothing left
                    to do.
                </p>
            </div>

            <Button as-child class="w-full">
                <Link :href="dashboard()">Go to dashboard</Link>
            </Button>
        </template>

        <Form
            v-else
            v-bind="AcceptInvitationController.store.form(props.invitationId)"
            v-slot="{ processing }"
            class="flex w-full flex-col gap-6"
        >
            <div class="space-y-1.5">
                <h1 class="text-xl font-semibold">Join {{ props.teamName }}</h1>
                <p class="text-sm text-muted-foreground">
                    You have been invited to join this team.
                </p>
            </div>

            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Accept invitation
            </Button>
        </Form>
    </div>
</template>
