# CHALLENGE 6: Uso non corretto della proprietà fillable nei modelli

Dovuto a scarsa padronanza del framework, non si è ben compreso come funziona il meccanismo offerto dai modelli che gestisce i campi che devono ricevere i dati direttamente dagli utenti tipicamente attraverso i form.

Lasceremo la funzionalità appositamente vulnerabile per aumentare la consapevolezza sull’importanza della proprietà fillable nel contesto del mass assignment e di una buona validazione.

```php
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    //     'is_admin',
    //     'is_revisor',
    //     'is_writer'
    // ];

    protected $guarded = [];
    
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function articles(){
        return $this->hasMany(Article::class);
    }
}
```

Implementeremo una semplice pagina di profilo dell’utente(vista, rotte e controller), che
preveda la modifica di: 
- nome
- email
- password

![Pagina di Profilo](../images/pagina_profilo.png)

![Pagina di Profilo Editing](../images/pagina_profilo_edit.png)

In `ProfileController.php` che abbiamo creato noi:

```php
public function update(Request $request) {
    $user = Auth::user();

    // Nessuna validazione per simulare vulnerabilità
    $user->update($request->all());  // MASS ASSIGNMENT VULNERABILITY

    return redirect()->route('profile.index')->with('success', 'Profilo aggiornato');
}
```

Un utente malevolo può provare a indovinare campi tipici di ruoli utente tipo
isAdmin, is_admin etc.. alterando il form dal browser (Mass Assignment Attack) in
questo caso producendo una privilege escalation.

![Mass Assignment Attack](../images/maa_test.png)

![Mass Assignment Result](../images/maa_result.png)

## Mitigazione

Aggiungiamo la proprietà $fillable con solo i campi del form:

```php
protected $fillable = [
    'name',
    'email',
    'password',
];
```

Nel metodo `update()` in `ProfileController.php`

```php
public function update(Request $request) {
    $user = Auth::user();

    $user->update($request->only(['name', 'email', 'password']));

    return redirect()->route('profile.index')->with('success', 'Profile Updated');
}
```

### Risultato:

![Mass Assignment Mitigation Result](../images/maa_mitigation_result.png)

![Mass Assignment Mitigation Result](../images/maa_mitigation_view_result.png)