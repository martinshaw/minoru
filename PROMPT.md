# Original request

I have a new private github repo martinshaw/minoru. It should be a monorepo containing the package as described and an example Laravel project which uses the package and a documentation github pages site which replaces the gitbooks site mentioned later. I have partially implemented a Laravel which additively provides CMS functionality for my freelance Laravel sites. This is named Minoru (formerly named Rivet). It is partially implemented here: https://github.com/minoru-org/minoru. It has partial gitbooks documentation site here:  https://minoru-org.gitbook.io/minoru/documentation . I have roughly implemented functionality which I would like to be part of the new refined package in a real world functional website, under the naming Rivet, here: https://github.com/martinshaw/capitumconnect.com/tree/master/app/Rivet . 
Basically, once the package is installed in a Laravel application, and a TUI install wizard command has been ran, a Filament backend panel should be made available to the developer and clients. I should be able to configure whether Filament's own auth UI is used for backend authentication or whether an application auth UI is used. Extend the filament panel if needed to add Minoru config cleanly using helper methods/callbacks.
The developer or an AI agent, developing the consuming app, can make use of a number of scaffolding commands for the following features:
1. Forms;  based on existing implemention here https://github.com/martinshaw/capitumconnect.com/tree/master/app/Rivet/Forms 
   1. Once created using the scafolding command (or AI agent's equivalent), it should store in code as a class in the consuming app which extends a base class in the package, the following as callback method configurable values:
      1. name, 
      2. title (optional, infered from name if not used), 
      3. description (optional, empty)
      4. "can create response" (optional, true), 
      5. "auth guards" (optional, empty),
      6. list of field names for fields which should be displayed in the table for that Form's responses (optional, empty)
      7. a Schema inspired by Form Fields in Filament https://filamentphp.com/docs/5.x/forms/overview#form-fields ,
      8. callback method for processing data before being validated (optional, pass verbatim data array)
      9. callback method for processing data before being stored (optional, same)
      10. validation rules for create
      11. validation rules for update
      12. "can delete response" (passes Form Response record) (optional, true)
   2. Only when there is one form class in the application, should the Forms feature appear in the Minoru package's Filament backend. This should be detected just as the Filament package detects its pages and widgets.
   3. In the sidebar it should appear as "Forms". Clicking it should show the table (index) page for Forms which shows each Form (as configured in its class file) in a Filament table with typical columns like "Name", "Number of Responses", "Is Enabled". Clicking a row should show the form (show) page for a Form. The filament form displayed on this page should be disabled because Minoru Forms are configured by code in the form's class file (not always the case as discussed further in the next point). A Filament relation manager table should show the responses for the selected Minoru Form with appropriate filters. That table should include creation date, and configured additional columns.
   4. As mentioned above, there may be cases where the client should be able to alter a value which is typically configured in code by returning a definite value in a method which is extended from the base class. I should be able to do this by returning a helper function which indicates the data type, then when displaying the Minoru form's filament form fields, you should reflect the class an notice that a helper function for the relevant type was returned, if so, make the field editable, store any stored changes and use that value when working with the form on form response submission etc...
      1. Pseudo code to explain concept (improve on this ): `public static function getName(): string { return static::editable('string'); }`
   5. You may use Sushi package (as I have done in the existing real world app) or explore a better work around to use the resolved class files as the data which is displayed as model records in a Filament resource.
   6. The package should also generate type strict library typescript code for each of the forms which empowers me as a frontend developer (or an AI agent) implementing a new / existing frontend page, to create/read/update/delete a form response from the frontend as a secure AJAX request (with precognition, optional idempotency etc...). Also give me a type strict helper hook which extends the Inertia `useForm` hook for each form.
      1. For example `useAppContactForm()` should give me errors and data types based on the code driven configuration for that form in the PHP class file for `AppContact.php`
This monorepo should also contain an example app (as mentioned) which uses the Laravel installer to scaffold a typical inertia react app, adds a basic fictional business SPA  with contact form (like this real world site https://capitumconnect.com/). It should implement and make use of only this Minoru package and some custom React Frontend design work. Also make a basic github pages docs website which markets the package and its features as they grow (see https://github.com/martinshaw/laravel-go-tenancy/tree/master/pages  which drives https://martinshaw.github.io/laravel-go-tenancy/  as example). 

Impress me, make it polymorphic and easy to integrate into an existing or new app and keep it simple. 

Add this prompt to a markdown file in the repo root.

Before each pass, add relevant cursorindexingignore and cursorignore files to reduce the cost of this AI agent and improve efficiency throughout. 

Add useful and relevant unit tests to the package.
