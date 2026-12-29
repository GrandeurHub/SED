@extends('layouts.app')
@section('title', 'About')

@section('content')
    <div class="page-head">
        <div><h1>About</h1><p class="muted">SED Management System · Socioeconomics Division</p></div>
    </div>

    <div class="card prose">
        <h2>What this system does</h2>
        <p>The SED Management System keeps the Division's project documents, service contractor contracts and RFPs, and inventory records in one place. Every person signs in with their own account, and what they can see or change depends on their role and on the projects they were given.</p>

        <h3>Signing in and the Home page</h3>
        <ul>
            <li>Sign in with your email and password (hold the eye button to peek at the password while you type).</li>
            <li>The <strong>Home</strong> page shows counts of project files, contracts, RFPs and inventory records, a card for each project you can open, and the files added most recently. You only see what you are allowed to open.</li>
            <li>The sidebar shows your name with your position under it. A Super Administrator or Administrator sees the position followed by the role, for example <em>Computer Programmer I | Super Administrator</em>.</li>
        </ul>

        <h3>Projects</h3>
        <ul>
            <li>One Project Management page with a dropdown for the Division's projects. Administrators keep the list under <strong>Settings → Project Titles</strong>, where a project's code and title can be added or edited.</li>
            <li>Each project has tabs for <strong>Protocol, PPMP, Proposal, Reports</strong> and <strong>Legal</strong>, with a search bar.</li>
            <li>On the <strong>PPMP</strong> tab every file is added with its own <em>Title</em> and <em>PPMP Year</em>, and the year is shown in the list.</li>
            <li>On the <strong>Proposal</strong> and <strong>Reports</strong> tabs every file is added with its own <em>Title</em>, one file at a time.</li>
            <li>On the <strong>Legal</strong> tab you choose the <em>Type of Document</em> first: MOA (Memorandum of Agreement), LOA (Letter of Agreement) or MOU (Memorandum of Understanding). The type is shown in the list and can be searched.</li>
            <li>PDF, Word and Excel files can be previewed in the browser and downloaded. Administrators can add files; only a Super Administrator can delete them.</li>
            <li>People only see the projects a Super Administrator assigned to their account.</li>
        </ul>

        <h3>Contracts and RFPs</h3>
        <ul>
            <li>Two tabs: <strong>Contract</strong> (SC Contract, scanned) and <strong>RFP</strong> (Request for Personnel).</li>
            <li>The service contractor is chosen from the accounts that have an ID number. The list shows the contractor's name and <em>ID Number</em> in separate columns, together with the position, year and contract period (from and to dates inside the chosen year).</li>
            <li>An RFP is added by choosing its <strong>Type</strong> first: <em>Renewal</em>, <em>Replacement</em> or <em>New Vacancy</em>. For a Renewal or a Replacement you then select the service contractor; for a New Vacancy the contractor box stays disabled because nobody has been hired yet. After that come the position, the year and the RFP period. The RFP tab can also be filtered by type.</li>
            <li>Search by contractor name or ID number, filter by contractor and year, and sort the list by clicking any column header. The list shows 10 rows at a time; <strong>Rows per page</strong> switches to 20, 50 or 100.</li>
            <li>A Super Administrator can delete a contract or RFP, and its file is kept. The red <strong>Restore</strong> button under <em>Add Contract</em> / <em>Add RFP</em> lists the deleted files of that tab, and a Super Administrator or Administrator can bring them back.</li>
            <li>Tick the files you want (or the box in the header to select all on the page) and press <strong>Download selected (ZIP)</strong> to get them in one file. <span class="badge badge--preview">Preview</span> is purple and <span class="badge badge--download">Download</span> is green.</li>
            <li>A User account only sees the contracts and RFPs filed under their own name.</li>
        </ul>

        <h3>Inventory</h3>
        <ul>
            <li>Records with barcode number, item, category, brand or model, serial number, quantity, unit, cost, date acquired, location, accountable, co-accountable, condition and remarks.</li>
            <li>Condition is <span class="badge badge--serviceable">Serviceable</span> <span class="badge badge--unserviceable">Unserviceable</span> <span class="badge badge--under-repair">Under Repair</span> or <span class="badge badge--for-repair">For Repair</span>.</li>
            <li>Boxes at the top show each category (click one to filter). Search, filter by category, condition, accountable, co-accountable and location, and sort by any column. <strong>Rows per page</strong> shows 10 rows by default, or 20, 50 or 100.</li>
            <li>The <strong>Last updated</strong> column, after Acquired, shows the date a record was last added or changed.</li>
            <li>The <strong>Map</strong> button, after the Export buttons, shows the map of the SED property blocks, with a <em>Download map</em> button.</li>
            <li>IT Equipment recorded as a <strong>Set</strong> (for example a Desktop Set) can list its parts, and each part can be assigned to a different person.</li>
            <li>Accountable and Co-Accountable names come from the accounts. An account labeled <strong>Permanent Employee</strong> is listed under Accountable, and one labeled <strong>Contract of Service</strong> under Co-Accountable. Set the label in Account Management; an account with no label is not listed.</li>
            <li>The current list can be <strong>printed</strong> or exported to <strong>Excel</strong> or <strong>PDF</strong>, with the filters and sorting you chose.</li>
        </ul>

        <h3>Accounts</h3>
        <ul>
            <li>Super Administrators and Administrators open <strong>Account Management</strong> to create and edit accounts with first name, middle name, last name, ID number, email, role, <strong>employment type</strong> (Permanent Employee or Contract of Service), current position and the projects the account can open. The list is ordered by role (Super Administrator, Administrator, User) and can be sorted by clicking the ID No., Name, Email, Role, Employment or Created header. Click a name to see that person's profile.</li>
            <li>A new password needs <strong>at least 8 characters with uppercase and lowercase letters, a number and a special symbol</strong>. The same rule applies when a password is changed.</li>
            <li>Deleted accounts move to <strong>Inactive accounts</strong>, where a Super Administrator or Administrator can restore them.</li>
            <li><strong>My Profile</strong> shows the ID number and current position taken from the latest contract, followed by the position and duration of every uploaded contract. An account with no uploaded contract (for example an Administrator) can have its position set by a Super Administrator or Administrator from the positions encoded in Settings.</li>
            <li>To change your photo, hover over it on My Profile and click the camera icon. You <strong>crop</strong> the picture first (drag to move it, slide to zoom), and it is saved when you confirm. Photos are stored as clean squares so they stay sharp in the sidebar and lists.</li>
            <li>Super Administrators and Administrators can also manage the photo of any account (except that Administrators cannot change a Super Administrator) from <strong>Account Management</strong>: the <em>Profile photo</em> box in <em>New account</em> and <em>Edit</em> shows the current photo, lets you choose a new one and <strong>crop</strong> it first, and lets you remove it. Nothing changes until you press Save.</li>
            <li><strong>Settings</strong> has two pages: <strong>Add Position</strong>, the list of positions used on contracts and RFPs, and <strong>Project Titles</strong>, the code and title of each project.</li>
        </ul>

        <h3>Using the system</h3>
        <ul>
            <li>The sidebar can be hidden to icons only and opened again, and the whole system can be switched between a light and a dark theme.</li>
            <li>Uploaded files are stored privately and can only be opened by people who are allowed to see them.</li>
        </ul>

        <h3>Who can do what</h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Feature</th>
                    <th><span class="badge badge--role-super_admin">Super Administrator</span></th>
                    <th><span class="badge badge--role-admin">Administrator</span></th>
                    <th><span class="badge badge--role-user">User</span></th>
                </tr>
                </thead>
                <tbody>
                <tr><td>Open project files (preview, download)</td><td>All projects</td><td>Assigned projects</td><td>Assigned projects</td></tr>
                <tr><td>Add project files</td><td>Yes</td><td>Assigned projects</td><td>No</td></tr>
                <tr><td>Delete files</td><td>Yes</td><td>No</td><td>No</td></tr>
                <tr><td>Restore deleted contracts and RFPs</td><td>Yes</td><td>Yes</td><td>No</td></tr>
                <tr><td>View contracts and RFPs</td><td>All</td><td>All</td><td>Own only</td></tr>
                <tr><td>Add contracts and RFPs</td><td>Yes</td><td>Yes</td><td>No</td></tr>
                <tr><td>View, print and export inventory</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                <tr><td>Add and edit inventory</td><td>Yes</td><td>Yes</td><td>No</td></tr>
                <tr><td>Delete inventory records</td><td>Yes</td><td>No</td><td>No</td></tr>
                <tr><td>Settings (positions, project codes and titles)</td><td>Yes</td><td>Yes</td><td>No</td></tr>
                <tr><td>Create, edit and delete accounts, assign projects</td><td>Yes</td><td>Yes (not Super Administrator accounts)</td><td>No</td></tr>
                <tr><td>Restore accounts from Inactive accounts</td><td>Yes</td><td>Yes (not Super Administrator accounts)</td><td>No</td></tr>
                <tr><td>Change own profile photo (with crop)</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                <tr><td>Upload, crop or remove the photo of any account (Account Management)</td><td>Yes</td><td>Yes (not Super Administrator accounts)</td><td>No</td></tr>
                <tr><td>Set own position while there is no uploaded contract</td><td>Yes</td><td>Yes</td><td>No</td></tr>
                </tbody>
            </table>
        </div>

        <hr class="about-divider">
        <p class="about-developer"><strong>System Developer:</strong> Grandeur S. Cargamento</p>
    </div>
@endsection
