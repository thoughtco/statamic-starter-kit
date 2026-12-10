/*
 * Precognition form handler.
 *
 * Multi-page forms (Forms Pro): pass `pages` (the page ids, in order) and render each page
 * inside `<template x-if="currentPage === 'page_id'">`. Pages before the last are posted in the
 * background and the server works out the next page from the page logic set in the CP (the
 * answers so far are kept in a partial submission). The last page goes through precognition
 * as normal. `_page` is added to the precognition data so live validation and the final submit
 * are checked against the page the visitor is on.
 *
 * Without `pages` (or with one page) it behaves as a normal single page form.
 */
const FormHandler = (params = {}) => ({
    params: params,
    success: false,
    submitted: false,
    form: null,
    pages: params.pages ?? [],
    currentPage: (params.pages ?? [])[0] ?? null,
    visited: [],
    get isMultiPage() {
        return this.pages.length > 1;
    },
    get pageIndex() {
        return Math.max(this.pages.indexOf(this.currentPage), 0);
    },
    get isFirstPage() {
        return this.pageIndex === 0;
    },
    get isFinalPage() {
        return ! this.isMultiPage || this.pageIndex === this.pages.length - 1;
    },
    init() {
        let data = JSON.parse(this.$refs.form.getAttribute('x-data')).form;

        if (this.isMultiPage) {
            data._page = this.currentPage;
            this.visited = [this.currentPage];
        }

        this.form = this.$form(
            'post',
            this.$refs.form.getAttribute('action'),
            data,
            {
                headers: {
                    'X-CSRF-Token': {
                        toString: () => this.$refs.form.querySelector('[name="_token"]').value,
                    }
                }
            }
        );

        if (params.errors) {
            this.form.setErrors(params.errors);
        }
    },
    goTo(page) {
        this.form.setErrors({});
        this.currentPage = page;

        if (this.isMultiPage) {
            this.form._page = page;
        }

        if (this.params.onPageChange) {
            this.params.onPageChange(this);
        }

        const formEl = this.$refs.form;
        this.$nextTick(() => formEl?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    },
    goToPreviousPage() {
        if (this.visited.length <= 1) {
            return;
        }

        this.visited.pop();
        this.goTo(this.visited[this.visited.length - 1]);
    },
    submit() {
        if (this.params.beforeSubmit ?? false) {
            this.params.beforeSubmit(this);

            return;
        }

        this.submitWithoutInterception();
    },
    submitWithoutInterception() {
        if (! this.isFinalPage) {
            this.submitPage();

            return;
        }

        this.submitted = true

        if (this.params.nativeSubmit ?? false) {
            this.$refs.form.requestSubmit();

            return;
        }

        this.form.submit()
            .then(response => {
                if (this.params.shouldReset ?? true) {
                    this.form.reset()
                }

                this.form.errors = {};
                this.$refs.form.reset()
                this.success = true
                this.submitted = false

                if (this.isMultiPage) {
                    this.visited = [this.pages[0]];
                    this.goTo(this.pages[0]);
                }

                if (this.params.onSuccess) {
                    this.params.onSuccess(this);
                }
            })
            .catch(error => {
                this.submitted = false

                if (this.params.onError) {
                    this.params.onError(this);
                }

                if (! Object.values(this.form.errors).length) {
                    if (error.response?.data?.error) {
                        this.form.errors = error.response.data.error;
                        return;
                    }

                    this.form.errors['_unspecified'] = error.response?.data?.message ?? error.message;
                }
            });
    },
    // Posts the current page's fields (the other pages aren't in the DOM) and moves to the next page.
    async submitPage() {
        this.submitted = true;
        this.form.setErrors({});

        let data = new FormData(this.$refs.form);
        data.set('_page', this.currentPage);

        try {
            const response = await fetch(this.$refs.form.getAttribute('action'), {
                method: 'POST',
                body: data,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const result = await response.json();

            if (response.ok && result.next_page) {
                this.visited.push(result.next_page);
                this.goTo(result.next_page);
            } else if (! response.ok) {
                this.form.setErrors(result.error ?? { _unspecified: result.message ?? 'Something went wrong' });

                if (this.params.onError) {
                    this.params.onError(this);
                }
            }
        } catch (error) {
            this.form.setErrors({ _unspecified: error.message });
        } finally {
            this.submitted = false;
        }
    }
});

export default FormHandler;
