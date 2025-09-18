# CHALLENGE 2: Operazioni critiche in get

Alcune funzionalità critiche potrebbero essere state implementate con rotte get
facilitando molto i giochi di un hacker in quanto si bypassa la protezione csrf.
Ci si espone a possibili attacchi *CSRF* portando in questo caso ad una **vertical
escalation of privileges**.

La procedura prevede di modificare lo script in `index.html` per impostare l'ID dell'utente target, quindi inviare la pagina alla vittima, che deve essere loggata e avere permessi di amministratore. 
Quando la vittima clicca su un bottone, verrà reindirizzata a una pagina di *distrazione*.

![Sus Page](../images/sus_page1.png)
![Sus Page](../images/sus_page2.png)
*Pagina di distrazione*

Dopo 5 secondi, un click su un bottone nascosto invia una richiesta per elevare l'utente ai privilegi di amministratore.

```php
<a id="csrf-link" href="http://internal.admin:8000/admin/7/set-admin" class="button" style="display: none;">Adopt a cute bear for free!</a>
```

## Mitigazione
- Cambiare le rotte incriminate da get a patch, eliminando il link nella vista rimpiazzandoli con un form. 
- Se non si è in Laravel assicurarsi che sia implementato e funzionante un meccanismo di protezione da csrf attack.

```php
Route::patch('/admin/{user}/set-admin', [AdminController::class, 'setAdmin'])->name('admin.setAdmin');
Route::patch('/admin/{user}/set-revisor', [AdminController::class, 'setRevisor'])->name('admin.setRevisor');
Route::patch('/admin/{user}/set-writer', [AdminController::class, 'setWriter'])->name('admin.setWriter');
```

Nel file `requests-table.blade.php`:

```html
<td>
    @switch($role)
        @case('admin')
            <form action="{{route('admin.setAdmin', $user)}}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-secondary">Enable {{$role}}</button>
            </form> 
            @break
        @case('revisor')
            <form action="{{route('admin.setRevisor', $user)}}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-secondary">Enable {{$role}}</button>
            </form> 
            @break
        @case('writer')
            <form action="{{route('admin.setWriter', $user)}}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-secondary">Enable {{$role}}</button>
            </form> 
        @break
    @endswitch
</td>
```

## ⚠️ **Attenzione**
Non è possibile farlo con una fetch o usando l’img per via delle politiche di cookie
impostate o di default che per fortuna non permettono l’invio dei cookie di sessione
in una request crossorigin.

`samesite=lax` (strict e none), in laravel si trova nel file `config/session.php`

## SameSite cookies — cosa significa (utile per difesa)

`SameSite=Strict`

Il cookie non viene inviato in richieste cross-site in nessun caso. Massima protezione CSRF, ma può rompere flussi legittimi cross-site (es. link da altri siti, SSO).

`SameSite=Lax`

Cookie inviati per richieste “top-level” di navigazione GET (es. clic su link) ma non per certe richieste cross-site (sottoformati e fetch POST). Offre un buon compromesso — spesso impostazione predefinita.

`SameSite=None`

Il cookie viene inviato cross-site ma solo su HTTPS e solo se è marcato Secure. Necessario per integrazioni cross-site intenzionali (es. embedded widgets che devono autenticare), ma meno sicuro per CSRF se non accompagnato da altre protezioni.