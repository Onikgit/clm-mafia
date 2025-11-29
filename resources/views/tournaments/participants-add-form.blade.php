@extends('layouts.ajax')

@section('content')
<div class="content-main" x-data="{
    message: '',
    messageType: '',

    submitForm(form) {
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            }
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => {
                    throw err;
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                this.message = data.message || 'Участник добавлен успешно';
                this.messageType = 'success';
                form.reset();
                // Сбросить автодополнение
                if (window.Alpine && this.$refs.autocomplete) {
                    const autocomplete = Alpine.$data(this.$refs.autocomplete);
                    if (autocomplete && autocomplete.clear) {
                        autocomplete.clear();
                    }
                }
            } else if (data.warning) {
                this.message = data.message || 'Участник добавлен с предупреждением';
                this.messageType = 'warning';
                form.reset();
            }

            setTimeout(() => {
                this.message = '';
            }, 5000);
        })
        .catch(error => {
            // Обработка ошибок валидации
            if (error.errors) {
                const errorMessages = Object.values(error.errors).flat();
                this.message = errorMessages.join(', ');
            } else if (error.message) {
                this.message = error.message;
            } else {
                this.message = 'Произошла ошибка при добавлении участника';
            }
            this.messageType = 'error';
            console.error(error);

            setTimeout(() => {
                this.message = '';
            }, 5000);
        });
    }
}">
    <div x-show="message"
         :class="messageType === 'success' ? 'alert-success' : (messageType === 'warning' ? 'alert-warning' : 'alert-error')"
         x-transition
         style="margin-bottom: 1rem; padding: 0.75rem; border-radius: 4px;">
        <span x-text="message"></span>
    </div>

    <form style="width: 100%" method="POST" action="{{ route('tournaments.participants.directAddPlayer', $tournament) }}" x-ref="addForm">
        @csrf

        <div x-ref="autocomplete" style="margin-bottom: 1.5rem;">
            @include('widgets.user-autocomplete', [
                'name' => 'user_id',
                'label' => 'Выберите пользователя',
                'placeholder' => 'Введите имя (мин. 2 символа)',
                'searchUrl' => route('users.search'),
                'selected' => null
            ])
        </div>

        <div class="flex-row gap-2">
            <span class="btn" @click="submitForm($refs.addForm)">Добавить</span>
        </div>
    </form>

    <style>
        /* Увеличиваем размер модального окна */
        .popup-content {
            min-width: 500px !important;
            max-width: 600px !important;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Увеличиваем блок автодополнения */
        .input-block {
            min-height: 80px;
        }

        /* Убираем прокрутку, увеличиваем высоту dropdown */
        .dropdwown-select-options {
            max-height: 300px !important;
            overflow-y: auto;
        }
    </style>
</div>
@endsection
