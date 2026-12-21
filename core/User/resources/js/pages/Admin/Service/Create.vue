<!--
OAuth2 Passport Server — a centralized, modular authorization server
implementing OAuth 2.0 and OpenID Connect specifications.

Copyright (c) 2026 Elvis Yerel Roman Concha

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.

Author: Elvis Yerel Roman Concha
Contact: yerel9212@yahoo.es

SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
    <div>
        <v-button
            :label="item.id ? '' : __('Add service')"
            :title="item.id ? __('Edit service') : __('Add service')"
            @click="open"
            :variant="item?.id ? 'success' : 'secondary'"
            :icon="
                item?.id
                    ? 'mdi mdi-pencil text-md'
                    : 'mdi mdi-plus-circle text-md'
            "
            :round="item?.id ? true : false"
        />

        <v-modal
            v-model="dialog"
            :title="__('Create New Service')"
            panel-class="w-full lg:w-4xl"
        >
            <template #body>
                <!-- Form Content -->
                <div class="p-6 space-y-6">
                    <v-input
                        v-model="form.name"
                        :error="form.errors.name"
                        :required="true"
                        :label="__('Service Name')"
                        :placeholder="__('Enter service name')"
                        :disabled="item?.system"
                    />

                    <v-switch
                        v-show="item?.system"
                        v-model="form.system"
                        :error="form.errors.system"
                        :label="__('System Service')"
                        :disabled="item?.system"
                        :placeholder="
                            __(
                                'System services have special permissions and cannot be deleted',
                            )
                        "
                    />

                    <v-textarea
                        v-model="form.description"
                        :error="form.errors.description"
                        :label="__('Description')"
                        :required="true"
                        :placeholder="__('Enter service description...')"
                        :disabled="item?.system"
                    />

                    <v-select
                        v-model="form.group_id"
                        :options="groups"
                        :placeholder="__('Select group')"
                        :required="true"
                        label-key="name"
                        value-key="id"
                        :label="__('Group')"
                        :error="form.errors.group_id"
                        v-if="!item?.id"
                        :disabled="item?.system"
                    />

                    <v-select
                        v-model="form.visibility"
                        :label="__('Visibility')"
                        :placeholder="__('Select visibility level')"
                        :options="visibilityOptions"
                        :required="true"
                        :error="form.errors.visibility"
                        :disabled="item?.system"
                    />
                </div>

                <!-- Actions -->
                <div
                    class="flex justify-end gap-3 p-6 border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 transition-colors duration-200"
                >
                    <v-button
                        @click="close"
                        :disabled="loading"
                        :label="__('Cancel')"
                        icon="mdi mdi-close-circle"
                        variant="danger"
                    />

                    <v-button
                        @click="handle"
                        :disabled="loading"
                        :icon="
                            item?.id
                                ? 'mdi mdi-content-save'
                                : 'mdi mdi-check-circle'
                        "
                        :label="
                            item?.id
                                ? __('Update service')
                                : __('Create service')
                        "
                        variant="success"
                    />
                </div>
            </template>
        </v-modal>
    </div>
</template>

<script setup>
import { ref } from "vue";
import VModal from "@/components/VModal.vue";
import VInput from "@/components/VInput.vue";
import VTextarea from "@/components/VTextarea.vue";
import VSwitch from "@/components/VSwitch.vue";
import VSelect from "@/components/VSelect.vue";
import VButton from "@/components/VButton.vue";
import { useForm, usePage } from "@inertiajs/vue3";

const page = usePage();

const emits = defineEmits(["created", "updated"]);

const props = defineProps({
    item: {
        type: Object,
        default: [],
    },
});

const dialog = ref(false);
const loading = ref(false);

const visibilityOptions = [
    { name: __("Private"), id: "private" },
    { name: __("Public"), id: "public" },
];

const form = useForm({
    name: null,
    description: null,
    group_id: null,
    system: false,
    visibility: null,
});

const groups = ref([]);

function close() {
    form.value = {};
    dialog.value = false;
    loading.value = false;
}

const resetForm = () => {
    form.name = "";
    form.description = "";
    form.group_id = "";
    form.system = false;
    form.visibility = false;
};

// Methods
const open = async () => {
    resetForm();
    dialog.value = true;
    if (props.item?.id) {
        form.name = props.item.name;
        form.description = props.item.description;
        form.group_id = props.item.group.id;
        form.system = props.item.system;
        form.visibility = props.item.visibility;
    }
    await getGroups();
};

const getGroups = async () => {
    try {
        const res = await $server.get(page.props.api.groups, {
            params: {
                per_page: 100,
            },
        });
        if (res.status == 200) {
            const values = res.data;
            groups.value = values.data;
        }
    } catch (error) {
        if (error?.response?.data?.message) {
            $notify.error(e.response.data.message);
        }
    } finally {
        loading.value = false;
    }
};

const createService = async () => {
    form.post(page.props.routes.services, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: (res) => {
            $notify.success(__("Service created successfully"));
            form.value = {};
            emits("created");
            dialog.value = false;
        },
        onError: (e) => {

            if (e?.message) {
                $notify.error(e.message);
            }
            
        },
        onFinish: () => {
            loading.value = false;
        },
    });
};

const updateService = async () => {
    form.put(props.item.links.update, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: (res) => {
            $notify.success(__("Service updated successfully"));
            form.value = {};
            emits("updated");
            dialog.value = false;
        },
        onError: (e) => {

            if (e?.message) {
                $notify.error(e.message);
            }
            
        },
        onFinish: () => {
            loading.value = false;
        },
    });
};

const handle = () => {
    loading.value = true;
    if (props.item?.id) {
        updateService();
    } else {
        createService();
    }
};
</script>

<style scoped>
.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>
