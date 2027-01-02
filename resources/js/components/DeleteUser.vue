<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

const passwordInput = useTemplateRef('passwordInput');

defineProps<{
    campaigns: {
        id: number;
        name: string;
        members: { id: number; name: string }[];
    }[];
}>();
</script>

<template>
    <div class="space-y-6">
        <Heading
            illustrated
            variant="small"
            title="Supprimer le compte"
            description="Vérifiez le devenir de vos campagnes avant de supprimer votre compte."
        />
        <div
            class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
        >
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">Suppression définitive</p>
                <p class="text-sm">
                    Les campagnes partagées sont transférées à un membre actif
                    de votre choix.
                </p>
            </div>
            <Dialog>
                <DialogTrigger as-child>
                    <Button variant="destructive" data-test="delete-user-button"
                        >Supprimer le compte</Button
                    >
                </DialogTrigger>
                <DialogContent class="max-h-[90dvh] overflow-y-auto">
                    <Form
                        v-bind="ProfileController.destroy.form()"
                        reset-on-success
                        @error="() => passwordInput?.focus()"
                        :options="{
                            preserveScroll: true,
                        }"
                        class="space-y-6"
                        v-slot="{ errors, processing, reset, clearErrors }"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle
                                >Confirmer la suppression du compte</DialogTitle
                            >
                            <DialogDescription>
                                Les campagnes sans autre membre actif seront
                                supprimées avec leurs contenus et médias. Les
                                campagnes partagées et leurs contenus resteront
                                accessibles à leurs membres. Le destinataire
                                choisi deviendra maître de jeu et pourra lire
                                les contenus réservés à ce rôle.
                            </DialogDescription>
                        </DialogHeader>

                        <div v-if="campaigns.length" class="grid gap-3">
                            <div
                                v-for="campaign in campaigns"
                                :key="campaign.id"
                                class="grid gap-1"
                            >
                                <Label
                                    :for="`campaign-action-${campaign.id}`"
                                    >{{ campaign.name }}</Label
                                >
                                <select
                                    v-if="campaign.members.length"
                                    :id="`campaign-action-${campaign.id}`"
                                    :name="`campaign_actions[${campaign.id}]`"
                                    required
                                    class="w-full rounded-md border bg-background p-2"
                                >
                                    <option value="">
                                        Choisir le nouveau propriétaire
                                    </option>
                                    <option
                                        v-for="member in campaign.members"
                                        :key="member.id"
                                        :value="member.id"
                                    >
                                        {{ member.name }}
                                    </option>
                                </select>
                                <template v-else>
                                    <input
                                        type="hidden"
                                        :name="`campaign_actions[${campaign.id}]`"
                                        value="0"
                                    />
                                    <p
                                        :id="`campaign-action-${campaign.id}`"
                                        class="text-sm"
                                    >
                                        Supprimer la campagne et ses contenus.
                                    </p>
                                </template>
                            </div>
                            <label class="flex items-start gap-2 text-sm">
                                <input
                                    name="confirm_campaign_deletion"
                                    type="checkbox"
                                    value="1"
                                    required
                                />
                                Je confirme les transferts et les suppressions
                                indiqués.
                            </label>
                            <InputError
                                :message="
                                    errors.campaign_actions ??
                                    errors.confirm_campaign_deletion
                                "
                            />
                        </div>
                        <InputError v-else :message="errors.campaign_actions" />

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only"
                                >Mot de passe</Label
                            >
                            <PasswordInput
                                id="password"
                                name="password"
                                ref="passwordInput"
                                placeholder="Mot de passe"
                                autocomplete="current-password"
                                required
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button
                                    variant="secondary"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    Annuler
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                data-test="confirm-delete-user-button"
                            >
                                Supprimer définitivement
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
