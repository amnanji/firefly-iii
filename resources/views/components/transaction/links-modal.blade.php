    <!-- Modal for links -->
    <div class="modal modal-xl fade" :id="'links_modal_' + index" data-bs-backdrop="static" tabindex="-1"
         :aria-labelledby="'links_modal_' + index" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5">Transaction relations</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col">
                                <p><em class="text-info">
                                        {{ __('firefly.explain_related') }}
                                    </em>
                                    <template x-if="0 === links[index].length">
                                        <em>{{ __('firefly.no_relations_yet') }}</em>
                                    </template>
                                </p>
                            </div>
                        </div>
                        <template x-if="links[index].length > 0">
                            <div class="row">
                                <div class="col">
                                    <table class="table table-sm table-bordered">
                                        <tr>
                                            <th colspan="2">{{ __('firefly.related_transactions') }}</th>
                                        </tr>
                                        <template x-for="link, key in links[index]" key="link.id">
                                            <tr>
                                                <td>
                                                    <template x-if="!link.editMode">
                                                        <span>
                                                            <template x-if="0 === link.group_id">
                                                                <span><span x-text="link.link_type_label"></span> <a :href="'transactions/show-by-journal/' + link.journal_id" target="_blank"><span x-text="link.journal_description"></span></a>
                                                                </span>
                                                            </template>
                                                            <template x-if="0 !== link.group_id">
                                                                <span><span x-text="link.link_type_label"></span> <a :href="'transactions/show/' + link.group_id" target="_blank"><span x-text="link.journal_description"></span></a>
                                                                </span>
                                                            </template>
                                                        </span>
                                                    </template>
                                                    <template x-if="link.editMode">
                                                        <div class="row">
                                                            <div class="col">
                                                                <div class="input-group">
                                                                <select name="new-link-type" class="form-control">
                                                                    <template x-for="type in formData.linkTypes ">
                                                                        <option :selected="type.id === link.link_type_id && 'inward' === link.link_type_direction"  :value="type.id + '_inward'" :label="type.inward" x-text="type.inward"></option>
                                                                    </template>
                                                                    <template x-for="type in formData.linkTypes">
                                                                        <option :selected="type.id === link.link_type_id && 'outward' === link.link_type_direction" :value="type.id + '_outward'" :label="type.outward" x-text="type.outward"></option>
                                                                    </template>
                                                                </select>
                                                                <button type="button" :data-index="index" :data-row-index="key" @click.prevent="saveEditedLink" class="btn btn-sm btn-outline-success"><em class="bi bi-check"></em></button>
                                                                </div>
                                                            </div>
                                                            <div class="col">
                                                                <input type="text" readonly class="form-control-plaintext" :value="link.journal_description">
                                                            </div>
                                                        </div>
                                                    </template>
                                                </td>
                                                <td class="w-20">
                                                    <template x-if="!link.editMode">
                                                    <div class="btn-group btn-group-sm">
                                                        <button :data-index="index" :data-row-index="key" @click.prevent="switchLink" class="btn btn-outline-secondary" title="{{ __('firefly.switch') }}"><em class="bi bi-arrow-left-right"></em></button>
                                                        <button :data-index="index" :data-row-index="key" @click.prevent="editLink" class="btn btn-outline-secondary" title="{{ __('firefly.edit') }}"><em class="bi bi-pencil"></em></button>
                                                        <button :data-index="index" :data-row-index="key" @click.prevent="removeLink" class="btn btn-outline-danger" title="{{ __('firefly.delete') }}"><em class="bi bi-trash"></em></button>
                                                    </div>
                                                    </template>
                                                </td>
                                            </tr>
                                        </template>

                                    </table>
                                </div>
                            </div>
                        </template>
                        <div class="row">
                            <div class="col">
                                <template x-if="'create' === formBehaviour.formType">
                                    <h5>{{ __('firefly.link_header_create') }}</h5>
                                </template>
                                <template x-if="'edit' === formBehaviour.formType">
                                    <h5>{{ __('firefly.link_header_edit') }}</h5>
                                </template>
                                <div class="row">
                                    <div class="col w-30">
                                        <input type="text" readonly class="form-control-plaintext" value="{{ __('firefly.this_transaction') }}">
                                    </div>
                                    <div class="col">
                                        <select class="form-select" name="link_type_id" :data-index="index" :id="'link_type_id_' + index">
                                            <template x-for="type in formData.linkTypes ">
                                                <option :value="type.id + '_inward'" :label="type.inward_translation" x-text="type.inward_translation"></option>
                                            </template>
                                            <template x-for="type in formData.linkTypes">
                                                <option :value="type.id + '_outward'" :label="type.outward_translation" x-text="type.outward_translation"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div class="col">
                                        <input type="text" name="search" :id="'links_modal_search_' + index" class="form-control linked-transactions-search" placeholder="{{ __('firefly.search_query_here') }}" aria-label="{{ __('firefly.search_query_here') }}">
                                    </div>
                                    <div class="col w-15 text-end">
                                        <input type="submit" name="submit" :data-index="index" @click.prevent="saveNewLink" value="{{ __('firefly.add') }}" class="btn btn-primary">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <div class="row inline" style="width:100%;">
                        <div class="col align-middle d-flex align-items-center">
                            <template x-if="'edit' === formBehaviour.formType">
                            <em><small>
                                    {{ __('firefly.auto_save_active') }}
                                </small></em>
                            </template>
                        </div>
                        <div class="col text-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('firefly.close') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
