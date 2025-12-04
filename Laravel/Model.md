# Estructura Correcta de un Modelo en Laravel

## Orden de las Secciones

### 1. **Traits**
- `HasFactory`, `SoftDeletes`, `Notifiable`, etc.
- Se declaran al inicio de la clase después de la definición

### 2. **Constantes**
- Estados, tipos, categorías
- Valores fijos que se usan en toda la aplicación
- Nomenclatura: `MAYÚSCULAS_CON_GUIONES`

### 3. **Propiedades de Tabla**
- `$table` - nombre de la tabla
- `$primaryKey` - clave primaria
- `$incrementing` - si el ID es autoincremental
- `$keyType` - tipo de dato de la clave
- `$timestamps` - si usa created_at/updated_at
- `$connection` - conexión de BD
- `$perPage` - paginación por defecto

### 4. **Asignación Masiva**
- `$fillable` - campos permitidos para asignación masiva
- `$guarded` - campos protegidos (alternativa a fillable)
- **Nota:** Usar uno u otro, no ambos

### 5. **Casting de Atributos**
- `$casts` - conversión automática de tipos de datos
- Ejemplos: datetime, boolean, array, json, decimal, encrypted

### 6. **Atributos Adicionales (Appends)**
- `$appends` - atributos calculados que se agregan al array/JSON
- Requieren un accessor correspondiente

### 7. **Valores por Defecto**
- `$attributes` - valores iniciales para nuevos registros

### 8. **Atributos Ocultos/Visibles**
- `$hidden` - oculta campos en array/JSON
- `$visible` - muestra solo campos específicos (alternativa a hidden)

### 9. **Eventos del Modelo (Boot)**
- `boot()` - método estático para eventos
- `creating`, `created`, `updating`, `updated`, `deleting`, `deleted`
- Lógica que se ejecuta automáticamente

### 10. **Relaciones**
- `belongsTo` - relación N:1
- `hasOne` - relación 1:1
- `hasMany` - relación 1:N
- `belongsToMany` - relación N:M
- `morphTo`, `morphMany` - relaciones polimórficas
- **Usar type hints de retorno**

### 11. **Scopes (Query Scopes)**
- Local scopes: `scopeNombre(Builder $query)`
- Permiten reutilizar consultas comunes
- Se llaman sin el prefijo "scope"

### 12. **Accessors (Getters)**
- Formato: `getNombreAttribute()`
- Atributos calculados o formateados
- Accesibles como propiedades del modelo

### 13. **Mutators (Setters)**
- Formato: `setNombreAttribute($value)`
- Modifican valores antes de guardar en BD
- Se ejecutan automáticamente al asignar valores

### 14. **Métodos Estáticos**
- Operaciones a nivel de clase
- No requieren instancia del modelo
- Ejemplos: generadores, búsquedas especiales, cálculos agregados

### 15. **Métodos de Instancia (Helpers)**
- Operaciones sobre un registro específico
- Lógica de negocio del modelo
- Acciones, validaciones, cálculos

### 16. **Métodos de Consulta Personalizados**
- Consultas especializadas
- Búsquedas complejas
- Carga de relaciones específicas

## Notas Importantes

- **Mantener el orden:** Facilita la lectura y mantenimiento
- **Agrupar por tipo:** Todas las relaciones juntas, todos los scopes juntos, etc.
- **Type hints:** Usar siempre en PHP 8+
- **Documentación:** PHPDoc en métodos complejos
- **Nombres descriptivos:** Claros y consistentes
- **SRP (Single Responsibility):** Cada método debe hacer una sola cosa

## Convenciones de Nomenclatura

- **Constantes:** `MAYÚSCULAS_CON_GUIONES`
- **Propiedades:** `$camelCase`
- **Métodos:** `camelCase()`
- **Scopes:** `scopeNombreDescriptivo()`
- **Accessors:** `getNombreAttribute()`
- **Mutators:** `setNombreAttribute()`
- **Relaciones:** nombre singular o plural según el tipo